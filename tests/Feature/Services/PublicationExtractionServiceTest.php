<?php

namespace Tests\Feature\Services;

use App\Ai\Agents\PublicationExtractor;
use App\Services\PublicationExtractionService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Laravel\Ai\Exceptions\InvalidApiKeyException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Files\LocalDocument;
use Laravel\Ai\Files\LocalImage;
use Laravel\Ai\Prompts\AgentPrompt;
use Tests\TestCase;

class PublicationExtractionServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const PRIMARY_MODEL = 'gemini-primary-test';

    private const FALLBACK_MODEL = 'gemini-fallback-test';

    public function test_extract_from_text_returns_the_complete_normalized_schema_without_api_calls(): void
    {
        $this->configureModels();

        $attemptedModels = [];

        PublicationExtractor::fake(function ($prompt, $attachments, $provider, string $model) use (&$attemptedModels): array {
            $attemptedModels[] = $model;

            return $this->publicationResponse();
        });

        $result = app(PublicationExtractionService::class)
            ->extractFromText('Source text containing publication metadata.');

        $this->assertSame([self::PRIMARY_MODEL => 1], array_count_values($attemptedModels));
        $this->assertSame([
            'title',
            'abstract',
            'authors',
            'source',
            'year',
            'academic_year',
            'pages',
            'doi',
            'language',
            'indexed_database',
            'category',
            'citation',
            'citation_format',
        ], array_keys($result));
        $this->assertSame('Aziza Karimova, Bobur Aliyev', $result['authors']);
        $this->assertSame(2026, $result['year']);
        $this->assertSame('10.1234/example', $result['doi']);
        $this->assertSame('international_journal', $result['category']);
        PublicationExtractor::assertPrompted(
            fn (AgentPrompt $prompt): bool => $prompt->model === self::PRIMARY_MODEL
                && $prompt->timeout === 45
                && $prompt->provider->name() === 'gemini',
        );
    }

    public function test_extract_from_text_rejects_empty_source_text(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Publication source text is required.');

        app(PublicationExtractionService::class)->extractFromText('   ');
    }

    public function test_extract_from_file_attaches_a_valid_image(): void
    {
        $this->configureModels();

        $attemptedModels = [];
        $attachments = [];
        PublicationExtractor::fake(function ($prompt, $fileAttachments, $provider, string $model) use (&$attemptedModels, &$attachments): array {
            $attemptedModels[] = $model;
            $attachments[] = $fileAttachments->first();

            return $this->publicationResponse();
        });

        $path = $this->createTemporaryFile('png', $this->tinyPng());

        try {
            $result = app(PublicationExtractionService::class)->extractFromFile($path);

            $this->assertSame([self::PRIMARY_MODEL => 1], array_count_values($attemptedModels));
            $this->assertInstanceOf(LocalImage::class, $attachments[0]);
            $this->assertSame('image/png', $attachments[0]->mimeType());
            $this->assertSame($path, $attachments[0]->path);
            $this->assertSame('Laravel AI SDK', $result['title']);
        } finally {
            unlink($path);
        }
    }

    public function test_extract_from_file_attaches_a_pdf_and_preserves_it_on_fallback(): void
    {
        $this->configureModels();

        $attempts = [];
        PublicationExtractor::fake(function ($prompt, $attachments, $provider, string $model) use (&$attempts): array {
            $attempts[] = [
                'model' => $model,
                'prompt' => $prompt,
                'attachment' => $attachments->first(),
            ];

            if ($model === self::PRIMARY_MODEL) {
                throw $this->overloadedException();
            }

            return $this->publicationResponse();
        });

        $path = $this->createTemporaryFile('pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< >>\n%%EOF\n");

        try {
            $result = app(PublicationExtractionService::class)->extractFromFile($path);

            $this->assertSame([
                self::PRIMARY_MODEL => 1,
                self::FALLBACK_MODEL => 1,
            ], array_count_values(array_column($attempts, 'model')));
            $this->assertInstanceOf(LocalDocument::class, $attempts[0]['attachment']);
            $this->assertSame('application/pdf', $attempts[0]['attachment']->mimeType());
            $this->assertSame($attempts[0]['prompt'], $attempts[1]['prompt']);
            $this->assertSame($attempts[0]['attachment'], $attempts[1]['attachment']);
            $this->assertSame('Laravel AI SDK', $result['title']);
        } finally {
            unlink($path);
        }
    }

    public function test_extract_from_file_rejects_an_unsupported_or_mismatched_mime_type(): void
    {
        $this->configureModels();

        $attemptedModels = [];
        PublicationExtractor::fake(function ($prompt, $attachments, $provider, string $model) use (&$attemptedModels): array {
            $attemptedModels[] = $model;

            return $this->publicationResponse();
        });

        $path = $this->createTemporaryFile('pdf', $this->tinyPng());

        try {
            try {
                app(PublicationExtractionService::class)->extractFromFile($path);
                $this->fail('A file with a mismatched MIME type should be rejected.');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('haqiqiy JPG, JPEG, PNG, WEBP yoki PDF', $exception->getMessage());
            }
        } finally {
            unlink($path);
        }

        $this->assertSame([], $attemptedModels);
        PublicationExtractor::assertNeverPrompted();
    }

    public function test_extract_from_file_rejects_a_missing_path_without_calling_the_agent(): void
    {
        $this->configureModels();

        $attemptedModels = [];
        PublicationExtractor::fake(function ($prompt, $attachments, $provider, string $model) use (&$attemptedModels): array {
            $attemptedModels[] = $model;

            return $this->publicationResponse();
        });

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'missing-publication-'.uniqid().'.pdf';

        try {
            app(PublicationExtractionService::class)->extractFromFile($path);
            $this->fail('A missing file should be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('fayl topilmadi', mb_strtolower($exception->getMessage()));
        }

        $this->assertSame([], $attemptedModels);
        PublicationExtractor::assertNeverPrompted();
    }

    public function test_extract_from_file_rejects_files_larger_than_ten_megabytes_without_calling_the_agent(): void
    {
        $this->configureModels();

        $attemptedModels = [];
        PublicationExtractor::fake(function ($prompt, $attachments, $provider, string $model) use (&$attemptedModels): array {
            $attemptedModels[] = $model;

            return $this->publicationResponse();
        });

        $png = $this->tinyPng();
        $path = $this->createTemporaryFile(
            'png',
            $png.str_repeat("\0", 10 * 1024 * 1024 + 1 - strlen($png)),
        );

        try {
            app(PublicationExtractionService::class)->extractFromFile($path);
            $this->fail('A file larger than 10 MB should be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('10 MB', $exception->getMessage());
        } finally {
            unlink($path);
        }

        $this->assertSame([], $attemptedModels);
        PublicationExtractor::assertNeverPrompted();
    }

    public function test_extract_normalizes_invalid_category_to_null_and_removes_doi_prefix(): void
    {
        $this->configureModels();

        PublicationExtractor::fake([
            [
                'title' => 'Test publication',
                'abstract' => null,
                'authors' => 'Ali Karim',
                'source' => null,
                'year' => null,
                'academic_year' => null,
                'pages' => null,
                'doi' => 'DOI: https://doi.org/10.5555/test',
                'language' => null,
                'indexed_database' => null,
                'category' => 'unknown_category',
                'citation' => null,
                'citation_format' => null,
            ],
        ]);

        $result = app(PublicationExtractionService::class)
            ->extractFromText('A publication with no reliable category.');

        $this->assertNull($result['category']);
        $this->assertSame('10.5555/test', $result['doi']);
    }

    public function test_extract_uses_fallback_model_after_a_503_response(): void
    {
        $this->configureModels();

        $attemptedModels = [];

        PublicationExtractor::fake(function ($prompt, $attachments, $provider, string $model) use (&$attemptedModels): array {
            $attemptedModels[] = $model;

            if ($model === self::PRIMARY_MODEL) {
                throw $this->overloadedException();
            }

            return $this->publicationResponse();
        });

        $result = app(PublicationExtractionService::class)
            ->extractFromText('Source text containing publication metadata.');

        $this->assertSame([
            self::PRIMARY_MODEL => 1,
            self::FALLBACK_MODEL => 1,
        ], array_count_values($attemptedModels));
        $this->assertSame('Laravel AI SDK', $result['title']);
        PublicationExtractor::assertPrompted(
            fn (AgentPrompt $prompt): bool => $prompt->model === self::FALLBACK_MODEL
                && $prompt->timeout === 45
                && $prompt->provider->name() === 'gemini',
        );
    }

    public function test_extract_uses_fallback_model_after_a_rate_limit(): void
    {
        $this->configureModels();

        $attemptedModels = [];

        PublicationExtractor::fake(function ($prompt, $attachments, $provider, string $model) use (&$attemptedModels): array {
            $attemptedModels[] = $model;

            if ($model === self::PRIMARY_MODEL) {
                throw RateLimitedException::forProvider('gemini', 429);
            }

            return $this->publicationResponse();
        });

        app(PublicationExtractionService::class)
            ->extractFromText('Source text containing publication metadata.');

        $this->assertSame([
            self::PRIMARY_MODEL => 1,
            self::FALLBACK_MODEL => 1,
        ], array_count_values($attemptedModels));
    }

    public function test_extract_returns_a_friendly_error_when_both_models_are_overloaded(): void
    {
        config(['app.locale' => 'uz']);
        $this->configureModels();

        $attemptedModels = [];

        PublicationExtractor::fake(function ($prompt, $attachments, $provider, string $model) use (&$attemptedModels): array {
            $attemptedModels[] = $model;

            throw $this->overloadedException();
        });

        try {
            app(PublicationExtractionService::class)
                ->extractFromText('Private source text must not appear in an error.');
            $this->fail('An unavailable service should have been reported.');
        } catch (\RuntimeException $exception) {
            $this->assertSame(503, $exception->getCode());
            $this->assertStringContainsString(
                'birozdan keyin qayta urinib ko‘ring',
                mb_strtolower($exception->getMessage(), 'UTF-8'),
            );
            $this->assertStringNotContainsString('Private source text', $exception->getMessage());
            $this->assertNull($exception->getPrevious());
        }

        $this->assertSame([
            self::PRIMARY_MODEL => 1,
            self::FALLBACK_MODEL => 1,
        ], array_count_values($attemptedModels));
    }

    public function test_extract_does_not_use_fallback_for_an_invalid_request(): void
    {
        config(['app.locale' => 'uz']);
        $this->configureModels();

        $attemptedModels = [];

        PublicationExtractor::fake(function ($prompt, $attachments, $provider, string $model) use (&$attemptedModels): never {
            $attemptedModels[] = $model;

            throw new RequestException(new Response(
                new \GuzzleHttp\Psr7\Response(400, [], '{"error":{"message":"invalid request"}}'),
            ));
        });

        try {
            app(PublicationExtractionService::class)
                ->extractFromText('Source text containing malformed metadata.');
            $this->fail('An invalid request should have been reported.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Gemini so‘rovini bajarib bo‘lmadi', $exception->getMessage());
            $this->assertNull($exception->getPrevious());
        }

        $this->assertSame([self::PRIMARY_MODEL => 1], array_count_values($attemptedModels));
    }

    public function test_extract_does_not_use_fallback_for_an_invalid_api_key(): void
    {
        config(['app.locale' => 'uz']);
        $this->configureModels();

        $attemptedModels = [];

        PublicationExtractor::fake(function ($prompt, $attachments, $provider, string $model) use (&$attemptedModels): never {
            $attemptedModels[] = $model;

            throw new InvalidApiKeyException('gemini', new Response(
                new \GuzzleHttp\Psr7\Response(401, [], '{"error":{"message":"invalid API key"}}'),
            ));
        });

        try {
            app(PublicationExtractionService::class)
                ->extractFromText('Source text containing publication metadata.');
            $this->fail('An invalid API key should have been reported.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Gemini so‘rovini bajarib bo‘lmadi', $exception->getMessage());
            $this->assertNull($exception->getPrevious());
        }

        $this->assertSame([self::PRIMARY_MODEL => 1], array_count_values($attemptedModels));
    }

    public function test_extract_does_not_retry_when_primary_and_fallback_models_are_the_same(): void
    {
        $this->configureModels(self::PRIMARY_MODEL, self::PRIMARY_MODEL);

        $attemptedModels = [];

        PublicationExtractor::fake(function ($prompt, $attachments, $provider, string $model) use (&$attemptedModels): never {
            $attemptedModels[] = $model;

            throw $this->overloadedException();
        });

        try {
            app(PublicationExtractionService::class)
                ->extractFromText('Source text containing publication metadata.');
            $this->fail('An unavailable service should have been reported.');
        } catch (\RuntimeException $exception) {
            $this->assertSame(503, $exception->getCode());
        }

        $this->assertSame([self::PRIMARY_MODEL => 1], array_count_values($attemptedModels));
    }

    public function test_command_reports_each_model_attempt_and_the_successful_model(): void
    {
        $this->configureModels();
        config(['ai.providers.gemini.key' => 'test-only-key']);

        $attemptedModels = [];

        PublicationExtractor::fake(function ($prompt, $attachments, $provider, string $model) use (&$attemptedModels): array {
            $attemptedModels[] = $model;

            if ($model === self::PRIMARY_MODEL) {
                throw $this->overloadedException();
            }

            return $this->publicationResponse();
        });

        $this->artisan('publications:extract', ['text' => 'A quoted publication source.'])
            ->expectsOutput('Matn qabul qilindi. Gemini sozlamalari tekshirilmoqda...')
            ->expectsOutput('Asosiy Gemini modeli [gemini-primary-test] ga so‘rov yuborilmoqda...')
            ->expectsOutput('[gemini-primary-test] javob bermadi; zaxira model [gemini-fallback-test] ga o‘tilmoqda...')
            ->expectsOutput('Javob [gemini-fallback-test] modelidan muvaffaqiyatli olindi.')
            ->assertExitCode(0);

        $this->assertSame([
            self::PRIMARY_MODEL => 1,
            self::FALLBACK_MODEL => 1,
        ], array_count_values($attemptedModels));
    }

    public function test_command_accepts_a_file_option_and_outputs_json(): void
    {
        $this->configureModels();
        config(['ai.providers.gemini.key' => 'test-only-key']);

        PublicationExtractor::fake([$this->publicationResponse()]);

        $path = $this->createTemporaryFile('pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< >>\n%%EOF\n");

        try {
            $this->artisan('publications:extract', ['--file' => $path])
                ->expectsOutput('Fayl qabul qilindi. Gemini sozlamalari tekshirilmoqda...')
                ->expectsOutput('Javob [gemini-primary-test] modelidan muvaffaqiyatli olindi.')
                ->expectsOutputToContain('"title": "Laravel AI SDK"')
                ->assertExitCode(0);
        } finally {
            unlink($path);
        }
    }

    private function configureModels(
        string $primaryModel = self::PRIMARY_MODEL,
        string $fallbackModel = self::FALLBACK_MODEL,
    ): void {
        config([
            'services.gemini.model' => $primaryModel,
            'services.gemini.fallback_model' => $fallbackModel,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function publicationResponse(): array
    {
        return [
            'title' => 'Laravel AI SDK',
            'abstract' => 'AI SDK haqida qisqa annotatsiya.',
            'authors' => 'Aziza Karimova, Bobur Aliyev',
            'source' => 'Journal of Laravel',
            'year' => 2026,
            'academic_year' => null,
            'pages' => '10-24',
            'doi' => 'https://doi.org/10.1234/example',
            'language' => 'Uzbek',
            'indexed_database' => 'Scopus',
            'category' => 'international_journal',
            'citation' => 'Karimova A., Aliyev B. Laravel AI SDK. 12(2), 10-24.',
            'citation_format' => 'APA',
        ];
    }

    private function createTemporaryFile(string $extension, string $contents): string
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'publication-');

        if ($temporaryPath === false) {
            throw new \RuntimeException('Unable to create a temporary publication file.');
        }

        $path = $temporaryPath.'.'.$extension;

        if (! rename($temporaryPath, $path) || file_put_contents($path, $contents) === false) {
            if (file_exists($temporaryPath)) {
                unlink($temporaryPath);
            }

            if (file_exists($path)) {
                unlink($path);
            }

            throw new \RuntimeException('Unable to write a temporary publication file.');
        }

        return $path;
    }

    private function tinyPng(): string
    {
        return base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l9sAAAAASUVORK5CYII=',
            true,
        ) ?: '';
    }

    private function overloadedException(): ProviderOverloadedException
    {
        $response = new Response(
            new \GuzzleHttp\Psr7\Response(503, [], '{"error":{"message":"temporarily unavailable"}}'),
        );

        return ProviderOverloadedException::forProvider(
            'gemini',
            503,
            new RequestException($response),
        );
    }
}
