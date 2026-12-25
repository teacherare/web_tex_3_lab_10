<?php

namespace Tests\Feature;

use App\Ai\Agents\EducationExtractor;
use App\Ai\Agents\ExperienceExtractor;
use App\Ai\Agents\OtherExtractor;
use App\Ai\Agents\TeachingExtractor;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Other;
use App\Models\Teaching;
use App\Models\User;
use App\Services\WebPageContentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Files\LocalDocument;
use Laravel\Ai\Files\LocalImage;
use Tests\TestCase;

class AdminFormAutofillControllerTest extends TestCase
{
    use RefreshDatabase;

    private const PRIMARY_MODEL = 'gemini-primary-test';

    private const FALLBACK_MODEL = 'gemini-fallback-test';

    public function test_education_extraction_returns_only_education_form_records_without_saving_them(): void
    {
        $this->actingAs($this->admin());
        $this->configureModels();
        EducationExtractor::fake([[
            'records' => [
                $this->educationRecord('First degree'),
                $this->educationRecord('Second degree'),
            ],
        ]]);

        $response = $this->postJson(route('admin.ai-autofill.extract', 'education'), [
            'source' => 'text',
            'text' => 'Two education records.',
            'privacy_consent' => '1',
        ]);

        $response->assertOk()
            ->assertJsonCount(2, 'data.records')
            ->assertJsonPath('data.records.0.level', 'Bachelor')
            ->assertJsonPath('data.records.1.institution', 'Second degree')
            ->assertJsonPath('data.records.0.translations.uz.institution', 'Birinchi ta’lim');
        $this->assertDatabaseCount('education', 0);
        EducationExtractor::assertPrompted(
            fn ($prompt): bool => $prompt->contains('Two education records.'),
        );
    }

    public function test_experience_extraction_returns_valid_form_fields_and_does_not_save_them(): void
    {
        $this->actingAs($this->admin());
        $this->configureModels();
        ExperienceExtractor::fake([[
            'records' => [[
                'category' => 'main',
                'organization' => 'Example University',
                'position' => 'Lecturer',
                'start_date' => '2020-09-01',
                'end_date' => '2024-06-30',
                'is_current' => false,
                'description' => 'Teaching and research.',
                'translations' => [
                    'organization' => 'Namunaviy universitet',
                    'position' => 'O‘qituvchi',
                    'description' => 'Ta’lim va tadqiqot.',
                ],
            ]],
        ]]);

        $response = $this->postJson(route('admin.ai-autofill.extract', 'experience'), [
            'source' => 'text',
            'text' => 'An experience record.',
            'privacy_consent' => '1',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.records.0.category', 'main')
            ->assertJsonPath('data.records.0.start_date', '2020-09-01')
            ->assertJsonPath('data.records.0.end_date', '2024-06-30')
            ->assertJsonPath('data.records.0.translations.uz.position', 'O‘qituvchi');
        $this->assertDatabaseCount('experiences', 0);
        ExperienceExtractor::assertPrompted(
            fn ($prompt): bool => $prompt->contains('An experience record.'),
        );
    }

    public function test_teaching_extraction_returns_only_teaching_form_fields_without_saving_them(): void
    {
        $this->actingAs($this->admin());
        $this->configureModels();
        TeachingExtractor::fake([[
            'records' => [[
                'category' => 'additional',
                'subject_name' => 'Applied Mathematics',
                'short_description' => 'A short description.',
                'full_description' => 'A detailed description.',
                'video_lessons' => 'Lesson one: https://example.test/lesson',
                'additional_material_links' => 'https://example.test/material',
                'translations' => [
                    'subject_name' => 'Amaliy matematika',
                    'short_description' => 'Qisqa tavsif.',
                    'full_description' => 'Batafsil tavsif.',
                    'video_lessons' => 'Birinchi dars',
                    'additional_material_links' => 'Qo‘shimcha material',
                ],
                'card_image' => 'must-not-be-returned',
            ]],
        ]]);

        $response = $this->postJson(route('admin.ai-autofill.extract', 'teaching'), [
            'source' => 'text',
            'text' => 'A teaching record.',
            'privacy_consent' => '1',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.records.0.category', 'additional')
            ->assertJsonPath('data.records.0.subject_name', 'Applied Mathematics')
            ->assertJsonPath('data.records.0.translations.uz.subject_name', 'Amaliy matematika')
            ->assertJsonMissingPath('data.records.0.card_image');
        $this->assertDatabaseCount('teachings', 0);
        TeachingExtractor::assertPrompted(
            fn ($prompt): bool => $prompt->contains('A teaching record.'),
        );
    }

    public function test_other_extraction_returns_only_other_form_fields_without_saving_them(): void
    {
        $this->actingAs($this->admin());
        $this->configureModels();
        OtherExtractor::fake([[
            'records' => [[
                'category' => 'achievement',
                'title' => 'Research award',
                'event_date' => '2025-05-10',
                'description' => 'Awarded for a research project.',
                'translations' => [
                    'title' => 'Tadqiqot mukofoti',
                    'description' => 'Tadqiqot loyihasi uchun berilgan.',
                ],
                'image' => 'must-not-be-returned',
            ]],
        ]]);

        $response = $this->postJson(route('admin.ai-autofill.extract', 'others'), [
            'source' => 'text',
            'text' => 'An achievement record.',
            'privacy_consent' => '1',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.records.0.category', 'achievement')
            ->assertJsonPath('data.records.0.event_date', '2025-05-10')
            ->assertJsonPath('data.records.0.translations.uz.title', 'Tadqiqot mukofoti')
            ->assertJsonMissingPath('data.records.0.image');
        $this->assertDatabaseCount('others', 0);
        OtherExtractor::assertPrompted(
            fn ($prompt): bool => $prompt->contains('An achievement record.'),
        );
    }

    public function test_education_image_source_is_attached_without_storing_the_file(): void
    {
        $this->actingAs($this->admin());
        $this->configureModels();
        $attachment = null;
        EducationExtractor::fake(function ($prompt, $attachments) use (&$attachment): array {
            $attachment = $attachments->first();

            return ['records' => [$this->educationRecord('Image institution')]];
        });
        $temporaryFiles = $this->formAutofillTemporaryFiles();

        $response = $this->post(route('admin.ai-autofill.extract', 'education'), [
            'source' => 'image',
            'file' => UploadedFile::fake()->createWithContent('education.png', $this->tinyPng()),
            'privacy_consent' => '1',
        ], ['Accept' => 'application/json']);

        $response->assertOk()->assertJsonPath('data.records.0.institution', 'Image institution');
        $this->assertInstanceOf(LocalImage::class, $attachment);
        $this->assertSame($temporaryFiles, $this->formAutofillTemporaryFiles());
        $this->assertDatabaseCount('education', 0);
    }

    public function test_teaching_pdf_source_is_attached_without_storing_the_file(): void
    {
        $this->actingAs($this->admin());
        $this->configureModels();
        $attachment = null;
        TeachingExtractor::fake(function ($prompt, $attachments) use (&$attachment): array {
            $attachment = $attachments->first();

            return ['records' => [[
                'category' => 'main',
                'subject_name' => 'PDF source course',
                'short_description' => null,
                'full_description' => null,
                'video_lessons' => null,
                'additional_material_links' => null,
                'translations' => [
                    'subject_name' => null,
                    'short_description' => null,
                    'full_description' => null,
                    'video_lessons' => null,
                    'additional_material_links' => null,
                ],
            ]]];
        });
        $temporaryFiles = $this->formAutofillTemporaryFiles();

        $response = $this->post(route('admin.ai-autofill.extract', 'teaching'), [
            'source' => 'pdf',
            'file' => UploadedFile::fake()->createWithContent(
                'teaching.pdf',
                "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< >>\n%%EOF\n",
            ),
            'privacy_consent' => '1',
        ], ['Accept' => 'application/json']);

        $response->assertOk()->assertJsonPath('data.records.0.subject_name', 'PDF source course');
        $this->assertInstanceOf(LocalDocument::class, $attachment);
        $this->assertSame($temporaryFiles, $this->formAutofillTemporaryFiles());
        $this->assertDatabaseCount('teachings', 0);
    }

    public function test_experience_url_source_uses_the_safe_web_page_service(): void
    {
        $this->actingAs($this->admin());
        $this->configureModels();
        $this->app->instance(
            WebPageContentService::class,
            new WebPageContentService(fn (string $host): array => ['8.8.8.8']),
        );
        Http::preventStrayRequests();
        Http::fake([
            'https://example.test/*' => Http::response(
                '<title>Work history</title><main><article><p>Experience source data.</p></article></main>',
                200,
                ['Content-Type' => 'text/html; charset=UTF-8'],
            ),
        ]);
        ExperienceExtractor::fake([[
            'records' => [[
                'category' => 'main',
                'organization' => 'Example employer',
                'position' => 'Researcher',
                'start_date' => '2020-01-01',
                'end_date' => null,
                'is_current' => false,
                'description' => 'Research.',
                'translations' => [
                    'organization' => null,
                    'position' => null,
                    'description' => null,
                ],
            ]],
        ]]);

        $response = $this->postJson(route('admin.ai-autofill.extract', 'experience'), [
            'source' => 'url',
            'url' => 'https://example.test/history',
            'privacy_consent' => '1',
        ]);

        $response->assertOk()->assertJsonPath('data.records.0.organization', 'Example employer');
        ExperienceExtractor::assertPrompted(
            fn ($prompt): bool => $prompt->contains('Page title: Work history')
                && $prompt->contains('Experience source data.'),
        );
        Http::assertSent(
            fn (Request $request): bool => $request->url() === 'https://example.test/history',
        );
    }

    public function test_rejects_extraction_without_external_service_consent_before_prompting(): void
    {
        $this->actingAs($this->admin());
        EducationExtractor::fake()->preventStrayPrompts();

        $this->postJson(route('admin.ai-autofill.extract', 'education'), [
            'source' => 'text',
            'text' => 'Private source material.',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['privacy_consent']);

        EducationExtractor::assertNeverPrompted();
        $this->assertDatabaseCount('education', 0);
    }

    public function test_only_an_active_administrator_can_use_the_new_extraction_route(): void
    {
        EducationExtractor::fake()->preventStrayPrompts();

        $this->postJson(route('admin.ai-autofill.extract', 'education'), [
            'source' => 'text',
            'text' => 'Source.',
            'privacy_consent' => '1',
        ])->assertUnauthorized();

        $this->actingAs($this->userWithRole('standard_user'))
            ->postJson(route('admin.ai-autofill.extract', 'education'), [
                'source' => 'text',
                'text' => 'Source.',
                'privacy_consent' => '1',
            ])->assertForbidden();

        EducationExtractor::assertNeverPrompted();
    }

    public function test_autofill_requests_are_limited_per_administrator(): void
    {
        $admin = $this->admin();
        $this->configureModels();
        EducationExtractor::fake([
            ['records' => [$this->educationRecord('Rate-limited institution')]],
        ]);

        for ($request = 0; $request < 10; $request++) {
            $this->actingAs($admin)
                ->postJson(route('admin.ai-autofill.extract', 'education'), [
                    'source' => 'text',
                    'text' => 'Education source.',
                    'privacy_consent' => '1',
                ])
                ->assertOk();
        }

        $this->actingAs($admin)
            ->postJson(route('admin.ai-autofill.extract', 'education'), [
                'source' => 'text',
                'text' => 'Education source.',
                'privacy_consent' => '1',
            ])
            ->assertTooManyRequests();

        $this->assertDatabaseCount('education', 0);
    }

    public function test_each_portfolio_form_renders_autofill_for_create_and_edit(): void
    {
        $admin = $this->admin();
        $education = Education::create([
            'level' => 'Bachelor',
            'institution' => 'Existing institution',
            'start_year' => 2015,
        ]);
        $experience = Experience::create([
            'category' => 'main',
            'organization' => 'Existing organization',
            'position' => 'Lecturer',
            'is_current' => false,
        ]);
        $teaching = Teaching::create([
            'category' => 'main',
            'subject_name' => 'Existing subject',
        ]);
        $other = Other::create([
            'category' => 'interest',
            'title' => 'Existing interest',
        ]);
        $forms = [
            [
                route('admin.education.create'),
                route('admin.education.edit', $education),
                'admin.ai-autofill.extract',
                'education',
                ['institution', 'start_year', 'translations[uz][institution]'],
            ],
            [
                route('admin.experience.create'),
                route('admin.experience.edit', $experience),
                'admin.ai-autofill.extract',
                'experience',
                ['category', 'start_date', 'is_current', 'translations[uz][organization]'],
            ],
            [
                route('admin.teaching.create'),
                route('admin.teaching.edit', $teaching),
                'admin.ai-autofill.extract',
                'teaching',
                ['subject_name', 'video_lessons', 'translations[uz][subject_name]'],
            ],
            [
                route('admin.others.create'),
                route('admin.others.edit', $other),
                'admin.ai-autofill.extract',
                'others',
                ['category', 'event_date', 'translations[uz][title]'],
            ],
        ];

        foreach ($forms as [$createUrl, $editUrl, $routeName, $section, $fields]) {
            foreach ([$createUrl, $editUrl] as $url) {
                $response = $this->actingAs($admin)->get($url);

                $response->assertOk()
                    ->assertSee('data-ai-autofill', false)
                    ->assertSee(route($routeName, $section), false)
                    ->assertSee('data-ai-privacy-consent', false)
                    ->assertSee('data-ai-record-selector', false)
                    ->assertSee('js/ai-form-autofill.js', false);

                foreach ($fields as $field) {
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
    }

    /**
     * @return array<string, mixed>
     */
    private function educationRecord(string $institution): array
    {
        return [
            'level' => 'Bachelor',
            'institution' => $institution,
            'speciality' => 'Computer science',
            'start_year' => 2015,
            'end_year' => 2019,
            'description' => 'A degree program.',
            'translations' => [
                'institution' => 'Birinchi ta’lim',
                'speciality' => 'Informatika',
                'description' => 'Ta’lim dasturi.',
            ],
        ];
    }

    private function configureModels(): void
    {
        config([
            'services.gemini.model' => self::PRIMARY_MODEL,
            'services.gemini.fallback_model' => self::FALLBACK_MODEL,
        ]);
    }

    private function admin(): User
    {
        return $this->userWithRole('admin');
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
    private function formAutofillTemporaryFiles(): array
    {
        $files = glob(sys_get_temp_dir().DIRECTORY_SEPARATOR.'form-ai-*');

        return $files === false ? [] : array_values($files);
    }
}
