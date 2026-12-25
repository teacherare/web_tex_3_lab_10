<?php

namespace Tests\Feature\Http\Controllers;

use App\Ai\Agents\PublicationExtractor;
use App\Models\Publication;
use App\Models\User;
use App\Services\WebPageContentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Files\LocalDocument;
use Laravel\Ai\Files\LocalImage;
use Laravel\Ai\Prompts\AgentPrompt;
use Tests\TestCase;

class PublicationExtractionControllerTest extends TestCase
{
    use RefreshDatabase;

    private const PRIMARY_MODEL = 'gemini-primary-test';

    private const FALLBACK_MODEL = 'gemini-fallback-test';

    public function test_returns_json_for_an_admin_text_request_without_creating_a_publication(): void
    {
        $this->actingAs($this->userWithRole('admin'));
        $this->configureModels();
        PublicationExtractor::fake([$this->publicationResponse()]);

        $response = $this->postJson(route('admin.publications.extract'), [
            'source' => 'text',
            'text' => 'Original publication title and author.',
            'privacy_consent' => '1',
        ]);

        $response->assertOk()->assertExactJson(['data' => $this->publicationResponse()]);
        $this->assertDatabaseCount('publications', 0);
        PublicationExtractor::assertPrompted(
            fn (AgentPrompt $prompt): bool => $prompt->contains('Original publication title and author.'),
        );
    }

    public function test_attaches_an_uploaded_image_for_analysis_without_storing_it_as_a_publication_file(): void
    {
        $this->actingAs($this->userWithRole('admin'));
        $this->configureModels();
        Storage::fake('public');
        $attachments = [];
        PublicationExtractor::fake(function ($prompt, $fileAttachments) use (&$attachments): array {
            $attachments[] = $fileAttachments->first();

            return $this->publicationResponse();
        });
        $beforeTemporaryFiles = $this->analysisTemporaryFiles();

        $response = $this->post(route('admin.publications.extract'), [
            'source' => 'image',
            'file' => UploadedFile::fake()->createWithContent('publication.png', $this->tinyPng()),
            'privacy_consent' => '1',
        ], ['Accept' => 'application/json']);

        $response->assertOk()->assertJsonPath('data.title', 'Detected publication');
        $this->assertInstanceOf(LocalImage::class, $attachments[0]);
        $this->assertSame($beforeTemporaryFiles, $this->analysisTemporaryFiles());
        $this->assertDatabaseCount('publications', 0);
        Storage::disk('public')->assertEmpty();
    }

    public function test_attaches_an_uploaded_pdf_for_analysis_and_removes_its_temporary_copy(): void
    {
        $this->actingAs($this->userWithRole('admin'));
        $this->configureModels();
        Storage::fake('public');
        $attachments = [];
        PublicationExtractor::fake(function ($prompt, $fileAttachments) use (&$attachments): array {
            $attachments[] = $fileAttachments->first();

            return $this->publicationResponse();
        });
        $beforeTemporaryFiles = $this->analysisTemporaryFiles();

        $response = $this->post(route('admin.publications.extract'), [
            'source' => 'pdf',
            'file' => UploadedFile::fake()->createWithContent(
                'publication.pdf',
                "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< >>\n%%EOF\n",
            ),
            'privacy_consent' => '1',
        ], ['Accept' => 'application/json']);

        $response->assertOk()->assertJsonPath('data.title', 'Detected publication');
        $this->assertInstanceOf(LocalDocument::class, $attachments[0]);
        $this->assertSame($beforeTemporaryFiles, $this->analysisTemporaryFiles());
        $this->assertDatabaseCount('publications', 0);
        Storage::disk('public')->assertEmpty();
    }

    public function test_extracts_a_web_page_for_an_admin_and_returns_the_structured_data(): void
    {
        $this->actingAs($this->userWithRole('admin'));
        $this->configureModels();
        $this->app->instance(
            WebPageContentService::class,
            new WebPageContentService(fn (string $host): array => ['8.8.8.8']),
        );
        Http::preventStrayRequests();
        Http::fake([
            'https://asaxiy.uz/*' => Http::response(
                '<title>Web title</title><main><article><p>Web publication source text.</p></article></main>',
                200,
                ['Content-Type' => 'text/html; charset=UTF-8'],
            ),
        ]);
        PublicationExtractor::fake([$this->publicationResponse()]);

        $response = $this->postJson(route('admin.publications.extract'), [
            'source' => 'url',
            'url' => 'https://asaxiy.uz/article/1',
            'privacy_consent' => '1',
        ]);

        $response->assertOk()->assertExactJson(['data' => $this->publicationResponse()]);
        $this->assertDatabaseCount('publications', 0);
        PublicationExtractor::assertPrompted(
            fn (AgentPrompt $prompt): bool => $prompt->contains('Page title: Web title')
                && $prompt->contains('Web publication source text.'),
        );
        Http::assertSent(
            fn (Request $request): bool => $request->url() === 'https://asaxiy.uz/article/1',
        );
    }

    public function test_rejects_missing_or_invalid_sources_and_missing_text_without_prompting_the_agent(): void
    {
        $this->actingAs($this->userWithRole('admin'));
        PublicationExtractor::fake()->preventStrayPrompts();

        $this->postJson(route('admin.publications.extract'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['source']);

        $this->postJson(route('admin.publications.extract'), ['source' => 'unknown'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['source']);

        $this->postJson(route('admin.publications.extract'), ['source' => 'text'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['text']);

        $this->assertDatabaseCount('publications', 0);
        PublicationExtractor::assertNeverPrompted();
    }

    public function test_rejects_an_image_with_an_invalid_mime_or_extension_without_prompting_the_agent(): void
    {
        $this->actingAs($this->userWithRole('admin'));
        PublicationExtractor::fake()->preventStrayPrompts();

        $response = $this->post(route('admin.publications.extract'), [
            'source' => 'image',
            'file' => UploadedFile::fake()->createWithContent('publication.png', 'not an image'),
            'privacy_consent' => '1',
        ], ['Accept' => 'application/json']);

        $response->assertUnprocessable()
            ->assertJsonPath(
                'message',
                'Faqat haqiqiy JPG, JPEG, PNG, WEBP yoki PDF fayllari qabul qilinadi.',
            );
        $this->assertDatabaseCount('publications', 0);
        PublicationExtractor::assertNeverPrompted();
    }

    public function test_rejects_a_pdf_with_a_non_pdf_extension_without_prompting_the_agent(): void
    {
        $this->actingAs($this->userWithRole('admin'));
        PublicationExtractor::fake()->preventStrayPrompts();

        $response = $this->post(route('admin.publications.extract'), [
            'source' => 'pdf',
            'file' => UploadedFile::fake()->createWithContent(
                'publication.txt',
                "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< >>\n%%EOF\n",
            ),
            'privacy_consent' => '1',
        ], ['Accept' => 'application/json']);

        $response->assertUnprocessable()->assertJsonValidationErrors(['file']);
        $this->assertDatabaseCount('publications', 0);
        PublicationExtractor::assertNeverPrompted();
    }

    public function test_rejects_files_over_ten_megabytes_without_prompting_the_agent(): void
    {
        $this->actingAs($this->userWithRole('admin'));
        PublicationExtractor::fake()->preventStrayPrompts();

        $response = $this->post(route('admin.publications.extract'), [
            'source' => 'pdf',
            'file' => UploadedFile::fake()->create('oversized.pdf', 10241, 'application/pdf'),
            'privacy_consent' => '1',
        ], ['Accept' => 'application/json']);

        $response->assertUnprocessable()->assertJsonValidationErrors(['file']);
        $this->assertContains(__('The file must not exceed 10 MB.'), $response->json('errors.file'));
        $this->assertDatabaseCount('publications', 0);
        PublicationExtractor::assertNeverPrompted();
    }

    public function test_rejects_non_https_urls_before_fetching_or_prompting_the_agent(): void
    {
        $this->actingAs($this->userWithRole('admin'));
        Http::preventStrayRequests();
        PublicationExtractor::fake()->preventStrayPrompts();

        $response = $this->postJson(route('admin.publications.extract'), [
            'source' => 'url',
            'url' => 'http://asaxiy.uz/article/1',
            'privacy_consent' => '1',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['url']);
        Http::assertNothingSent();
        $this->assertDatabaseCount('publications', 0);
        PublicationExtractor::assertNeverPrompted();
    }

    public function test_requires_an_authenticated_active_administrator(): void
    {
        PublicationExtractor::fake()->preventStrayPrompts();

        $this->postJson(route('admin.publications.extract'), ['source' => 'text', 'text' => 'Source'])
            ->assertUnauthorized();

        $this->actingAs($this->userWithRole('standard_user'))
            ->postJson(route('admin.publications.extract'), ['source' => 'text', 'text' => 'Source'])
            ->assertForbidden();

        $inactiveAdmin = $this->userWithRole('admin', false);
        $this->actingAs($inactiveAdmin)
            ->post(route('admin.publications.extract'), ['source' => 'text', 'text' => 'Source'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('publications', 0);
        PublicationExtractor::assertNeverPrompted();
    }

    public function test_limits_each_administrator_to_ten_requests_per_minute(): void
    {
        $firstAdmin = $this->userWithRole('admin');
        $secondAdmin = $this->userWithRole('admin');
        $this->configureModels();
        $promptCount = 0;
        PublicationExtractor::fake(function () use (&$promptCount): array {
            $promptCount++;

            return $this->publicationResponse();
        });

        for ($request = 0; $request < 10; $request++) {
            $this->actingAs($firstAdmin)
                ->postJson(route('admin.publications.extract'), [
                    'source' => 'text',
                    'text' => 'Source text.',
                    'privacy_consent' => '1',
                ])
                ->assertOk();
        }

        $this->actingAs($firstAdmin)
            ->postJson(route('admin.publications.extract'), [
                'source' => 'text',
                'text' => 'Source text.',
                'privacy_consent' => '1',
            ])
            ->assertTooManyRequests();

        $this->actingAs($secondAdmin)
            ->postJson(route('admin.publications.extract'), [
                'source' => 'text',
                'text' => 'Source text.',
                'privacy_consent' => '1',
            ])
            ->assertOk();

        $this->assertSame(11, $promptCount);
        $this->assertDatabaseCount('publications', 0);
    }

    public function test_renders_the_autofill_modal_on_create_and_edit_without_nested_forms(): void
    {
        $admin = $this->userWithRole('admin');
        $publication = Publication::create([
            'category' => 'book',
            'title' => 'Existing publication',
        ]);

        foreach ([
            route('admin.publications.create'),
            route('admin.publications.edit', $publication),
        ] as $url) {
            $response = $this->actingAs($admin)->get($url);
            $response->assertOk()
                ->assertSee('data-ai-autofill', false)
                ->assertSee(route('admin.publications.extract'), false)
                ->assertSee('js/ai-form-autofill.js', false)
                ->assertSee('value="Uzbek"', false)
                ->assertSee('value="Russian"', false)
                ->assertSee('value="English"', false)
                ->assertSee('value="handbook"', false)
                ->assertSee('value="book"', false)
                ->assertSee('value="book_chapter"', false);

            foreach ([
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
            ] as $field) {
                $response->assertSee($field, false);
            }

            $content = $response->getContent();
            $mainStart = strpos($content, '<main');
            $mainEnd = strpos($content, '</main>', $mainStart);
            $mainContent = substr($content, $mainStart, $mainEnd - $mainStart);

            $this->assertSame(1, substr_count($mainContent, '<form'));
            $this->assertSame(1, substr_count($mainContent, '</form>'));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function publicationResponse(): array
    {
        return [
            'title' => 'Detected publication',
            'abstract' => 'An abstract.',
            'authors' => 'Author One',
            'source' => 'Journal One',
            'year' => 2026,
            'academic_year' => null,
            'pages' => '1-10',
            'doi' => '10.1234/example',
            'language' => 'English',
            'indexed_database' => 'Scopus',
            'category' => 'international_journal',
            'citation' => 'Author One. Detected publication.',
            'citation_format' => 'APA',
        ];
    }

    private function userWithRole(string $role, bool $isActive = true): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'role' => $role,
            'is_active' => $isActive,
        ])->save();

        return $user;
    }

    private function configureModels(): void
    {
        config([
            'services.gemini.model' => self::PRIMARY_MODEL,
            'services.gemini.fallback_model' => self::FALLBACK_MODEL,
        ]);
    }

    private function tinyPng(): string
    {
        return base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l9sAAAAASUVORK5CYII=',
            true,
        ) ?: '';
    }

    /**
     * @return list<string>
     */
    private function analysisTemporaryFiles(): array
    {
        $files = glob(sys_get_temp_dir().DIRECTORY_SEPARATOR.'publication-ai-*');

        return $files === false ? [] : array_values($files);
    }
}
