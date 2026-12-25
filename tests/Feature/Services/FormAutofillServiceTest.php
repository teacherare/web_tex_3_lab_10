<?php

namespace Tests\Feature\Services;

use App\Ai\Agents\EducationExtractor;
use App\Ai\Agents\ExperienceExtractor;
use App\Ai\Agents\OtherExtractor;
use App\Ai\Agents\TeachingExtractor;
use App\Services\FormAutofillService;
use Tests\TestCase;

class FormAutofillServiceTest extends TestCase
{
    private const PRIMARY_MODEL = 'gemini-primary-test';

    private const FALLBACK_MODEL = 'gemini-fallback-test';

    public function test_education_records_are_limited_to_form_fields_and_valid_years(): void
    {
        $this->configureModels();
        EducationExtractor::fake([[
            'records' => [[
                'level' => ' Bachelor ',
                'institution' => 'Example University',
                'speciality' => 'Computer science',
                'start_year' => 1899,
                'end_year' => 2020,
                'description' => 'Degree program.',
                'translations' => [
                    'institution' => 'Namunaviy universitet',
                    'speciality' => null,
                    'description' => 'Ta’lim dasturi.',
                ],
                'private_identifier' => 'must-not-be-returned',
            ]],
        ]]);

        $data = app(FormAutofillService::class)
            ->extractFromText('education', 'Education source.');

        $this->assertSame([
            'records' => [[
                'level' => 'Bachelor',
                'institution' => 'Example University',
                'speciality' => 'Computer science',
                'start_year' => null,
                'end_year' => 2020,
                'description' => 'Degree program.',
                'translations' => [
                    'uz' => [
                        'institution' => 'Namunaviy universitet',
                        'speciality' => null,
                        'description' => 'Ta’lim dasturi.',
                    ],
                ],
            ]],
        ], $data);
    }

    public function test_experience_dates_are_strict_and_current_records_have_no_end_date(): void
    {
        $this->configureModels();
        ExperienceExtractor::fake([[
            'records' => [[
                'category' => 'main',
                'organization' => 'Example University',
                'position' => 'Lecturer',
                'start_date' => '2020-02-30',
                'end_date' => '2025-01-01',
                'is_current' => true,
                'description' => 'Teaching.',
                'translations' => [
                    'organization' => null,
                    'position' => null,
                    'description' => null,
                ],
                'email' => 'private@example.test',
            ]],
        ]]);

        $data = app(FormAutofillService::class)
            ->extractFromText('experience', 'Experience source.');

        $this->assertSame([
            'records' => [[
                'category' => 'main',
                'organization' => 'Example University',
                'position' => 'Lecturer',
                'start_date' => null,
                'end_date' => null,
                'is_current' => true,
                'description' => 'Teaching.',
                'translations' => [
                    'uz' => [
                        'organization' => null,
                        'position' => null,
                        'description' => null,
                    ],
                ],
            ]],
        ], $data);
    }

    public function test_teaching_categories_and_translation_keys_are_normalized(): void
    {
        $this->configureModels();
        TeachingExtractor::fake([[
            'records' => [[
                'category' => 'unsupported',
                'subject_name' => 'Applied mathematics',
                'short_description' => 'Short.',
                'full_description' => 'Detailed.',
                'video_lessons' => 'Video link.',
                'additional_material_links' => 'Material link.',
                'translations' => [
                    'subject_name' => 'Amaliy matematika',
                    'short_description' => null,
                    'full_description' => null,
                    'video_lessons' => null,
                    'additional_material_links' => null,
                ],
                'card_image' => 'private-path',
            ]],
        ]]);

        $data = app(FormAutofillService::class)
            ->extractFromText('teaching', 'Teaching source.');

        $this->assertSame([
            'records' => [[
                'category' => null,
                'subject_name' => 'Applied mathematics',
                'short_description' => 'Short.',
                'full_description' => 'Detailed.',
                'video_lessons' => 'Video link.',
                'additional_material_links' => 'Material link.',
                'translations' => [
                    'uz' => [
                        'subject_name' => 'Amaliy matematika',
                        'short_description' => null,
                        'full_description' => null,
                        'video_lessons' => null,
                        'additional_material_links' => null,
                    ],
                ],
            ]],
        ], $data);
    }

    public function test_other_records_reject_invalid_dates_and_unapproved_categories(): void
    {
        $this->configureModels();
        OtherExtractor::fake([[
            'records' => [[
                'category' => 'private-category',
                'title' => 'Achievement',
                'event_date' => '2025-13-40',
                'description' => 'Description.',
                'translations' => [
                    'title' => 'Yutuq',
                    'description' => null,
                ],
                'image' => 'must-not-be-returned',
            ]],
        ]]);

        $data = app(FormAutofillService::class)
            ->extractFromText('others', 'Other source.');

        $this->assertSame([
            'records' => [[
                'category' => null,
                'title' => 'Achievement',
                'event_date' => null,
                'description' => 'Description.',
                'translations' => [
                    'uz' => [
                        'title' => 'Yutuq',
                        'description' => null,
                    ],
                ],
            ]],
        ], $data);
    }

    private function configureModels(): void
    {
        config([
            'services.gemini.model' => self::PRIMARY_MODEL,
            'services.gemini.fallback_model' => self::FALLBACK_MODEL,
        ]);
    }
}
