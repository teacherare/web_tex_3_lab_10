<?php

namespace Tests\Feature;

use App\Jobs\RefreshScientificMetricJob;
use App\Models\ScientificMetric;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ScientificMetricControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_saves_all_profile_links_and_queues_one_refresh_per_configured_platform(): void
    {
        Queue::fake([RefreshScientificMetricJob::class]);

        $this->actingAs($this->userWithRole('admin'))
            ->put(route('admin.scientific-metrics.update'), [
                'profiles' => [
                    'scopus' => 'https://www.scopus.com/authid/detail.uri?authorId=57463410100',
                    'google_scholar' => 'https://scholar.google.com/citations?user=Scholar_123',
                    'web_of_science' => 'https://www.webofscience.com/wos/author/record/A-1234-2022',
                ],
            ])
            ->assertRedirect(route('admin.scientific-metrics.index'))
            ->assertSessionHas('success', __('Scientific metric profile URLs were saved and refreshes were queued.'));

        $this->assertDatabaseHas('scientific_metrics', [
            'platform' => 'scopus',
            'profile_url' => 'https://www.scopus.com/authid/detail.uri?authorId=57463410100',
            'refresh_status' => ScientificMetric::REFRESH_QUEUED,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('scientific_metrics', [
            'platform' => 'google_scholar',
            'profile_url' => 'https://scholar.google.com/citations?user=Scholar_123',
        ]);
        $this->assertDatabaseHas('scientific_metrics', [
            'platform' => 'web_of_science',
            'profile_url' => 'https://www.webofscience.com/wos/author/record/A-1234-2022',
        ]);

        Queue::assertPushedTimes(RefreshScientificMetricJob::class, 3);
    }

    #[DataProvider('validProfileUrls')]
    public function test_accepts_official_profile_url_structures(string $platform, string $profileUrl): void
    {
        Queue::fake([RefreshScientificMetricJob::class]);

        $this->actingAs($this->userWithRole('admin'))
            ->put(route('admin.scientific-metrics.update'), [
                'profiles' => $this->profilesWith($platform, $profileUrl),
            ])
            ->assertRedirect(route('admin.scientific-metrics.index'));

        $this->assertDatabaseHas('scientific_metrics', [
            'platform' => $platform,
            'profile_url' => $profileUrl,
        ]);
    }

    public static function validProfileUrls(): array
    {
        return [
            'Scopus' => ['scopus', 'https://www.scopus.com/authid/detail.uri?authorId=57463410100'],
            'Google Scholar' => ['google_scholar', 'https://scholar.google.com/citations?user=Scholar_123'],
            'Web of Science' => ['web_of_science', 'https://www.webofscience.com/wos/author/record/A-1234-2022'],
        ];
    }

    #[DataProvider('invalidProfileUrls')]
    public function test_rejects_profile_urls_with_an_unofficial_host_or_wrong_profile_structure(
        string $platform,
        string $profileUrl,
    ): void {
        Queue::fake([RefreshScientificMetricJob::class]);

        $this->actingAs($this->userWithRole('admin'))
            ->putJson(route('admin.scientific-metrics.update'), [
                'profiles' => $this->profilesWith($platform, $profileUrl),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['profiles.'.$platform]);

        $this->assertDatabaseCount('scientific_metrics', 0);
        Queue::assertNothingPushed();
    }

    public static function invalidProfileUrls(): array
    {
        return [
            'Scopus URL must contain a numeric authorId' => [
                'scopus',
                'https://www.scopus.com/authid/detail.uri?authorId=not-a-number',
            ],
            'Google Scholar URL must be a citations profile' => [
                'google_scholar',
                'https://scholar.google.com/scholar?q=author',
            ],
            'Web of Science URL must contain an author record ID' => [
                'web_of_science',
                'https://www.webofscience.com/wos/author/search',
            ],
        ];
    }

    public function test_rejects_unexpected_profile_keys(): void
    {
        Queue::fake([RefreshScientificMetricJob::class]);

        $this->actingAs($this->userWithRole('admin'))
            ->putJson(route('admin.scientific-metrics.update'), [
                'profiles' => [
                    'scopus' => null,
                    'google_scholar' => null,
                    'web_of_science' => null,
                    'other' => 'https://example.com',
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['profiles']);

        Queue::assertNothingPushed();
    }

    public function test_clearing_a_profile_hides_it_without_deleting_confirmed_statistics(): void
    {
        Queue::fake([RefreshScientificMetricJob::class]);

        $metric = ScientificMetric::query()->create([
            'platform' => 'scopus',
            'profile_url' => 'https://www.scopus.com/authid/detail.uri?authorId=123',
            'verified_profile_identifier' => 'scopus:123',
            'refresh_status' => ScientificMetric::REFRESH_SUCCEEDED,
            'documents_count' => 12,
            'citations_count' => 34,
            'h_index' => 5,
            'yearly_citations' => [['year' => 2025, 'citations_count' => 20]],
            'is_active' => true,
        ]);

        $this->actingAs($this->userWithRole('admin'))
            ->put(route('admin.scientific-metrics.update'), [
                'profiles' => $this->emptyProfiles(),
            ])
            ->assertRedirect(route('admin.scientific-metrics.index'));

        $metric->refresh();

        $this->assertNull($metric->profile_url);
        $this->assertFalse($metric->is_active);
        $this->assertSame(12, $metric->documents_count);
        $this->assertSame(34, $metric->citations_count);
        $this->assertSame(ScientificMetric::REFRESH_NOT_CONFIGURED, $metric->refresh_status);
        Queue::assertNothingPushed();
    }

    public function test_changing_profile_author_deactivates_old_statistics_until_the_new_profile_is_verified(): void
    {
        Queue::fake([RefreshScientificMetricJob::class]);

        $metric = ScientificMetric::query()->create([
            'platform' => 'scopus',
            'profile_url' => 'https://www.scopus.com/authid/detail.uri?authorId=123',
            'verified_profile_identifier' => 'scopus:123',
            'refresh_status' => ScientificMetric::REFRESH_SUCCEEDED,
            'documents_count' => 12,
            'citations_count' => 34,
            'is_active' => true,
        ]);

        $this->actingAs($this->userWithRole('admin'))
            ->put(route('admin.scientific-metrics.update'), [
                'profiles' => $this->profilesWith(
                    'scopus',
                    'https://www.scopus.com/authid/detail.uri?authorId=456',
                ),
            ])
            ->assertRedirect(route('admin.scientific-metrics.index'));

        $metric->refresh();

        $this->assertFalse($metric->is_active);
        $this->assertNull($metric->verified_profile_identifier);
        $this->assertSame(12, $metric->documents_count);
        $this->assertSame(34, $metric->citations_count);
        Queue::assertPushed(
            RefreshScientificMetricJob::class,
            fn (RefreshScientificMetricJob $job): bool => $job->scientificMetricId === $metric->id
                && $job->expectedProfileIdentifier === 'scopus:456',
        );
    }

    public function test_only_active_administrators_can_manage_profile_urls(): void
    {
        $payload = ['profiles' => $this->emptyProfiles()];

        $this->put(route('admin.scientific-metrics.update'), $payload)
            ->assertRedirect(route('login'));

        $this->actingAs($this->userWithRole('standard_user'))
            ->put(route('admin.scientific-metrics.update'), $payload)
            ->assertForbidden();

        $this->actingAs($this->userWithRole('admin', false))
            ->put(route('admin.scientific-metrics.update'), $payload)
            ->assertRedirect(route('login'));
    }

    public function test_admin_page_contains_only_profile_urls_and_per_platform_refresh_status(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('admin.scientific-metrics.index'))
            ->assertOk()
            ->assertSee('Scopus')
            ->assertSee('Google Scholar')
            ->assertSee('Web of Science')
            ->assertSee('profiles[scopus]', false)
            ->assertSee('Save and update')
            ->assertDontSee('Profile screenshot')
            ->assertDontSee('documents_count')
            ->assertDontSee('i10_index')
            ->assertDontSee('Metrics date');

        $this->actingAs($this->userWithRole('admin'))
            ->withSession(['locale' => 'uz'])
            ->get(route('admin.scientific-metrics.index'))
            ->assertOk()
            ->assertSee('Ilmiy ko‘rsatkichlar');
    }

    /**
     * @return array<string, string|null>
     */
    private function emptyProfiles(): array
    {
        return [
            'scopus' => null,
            'google_scholar' => null,
            'web_of_science' => null,
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private function profilesWith(string $platform, string $profileUrl): array
    {
        $profiles = $this->emptyProfiles();
        $profiles[$platform] = $profileUrl;

        return $profiles;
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
}
