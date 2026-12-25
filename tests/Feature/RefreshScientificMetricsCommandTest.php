<?php

namespace Tests\Feature;

use App\Jobs\RefreshScientificMetricJob;
use App\Models\ScientificMetric;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RefreshScientificMetricsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_queues_all_configured_profiles_without_fetching_them_inline(): void
    {
        Queue::fake([RefreshScientificMetricJob::class]);

        ScientificMetric::query()->create([
            'platform' => 'scopus',
            'profile_url' => 'https://www.scopus.com/authid/detail.uri?authorId=123',
            'is_active' => false,
        ]);
        ScientificMetric::query()->create([
            'platform' => 'google_scholar',
            'profile_url' => 'https://scholar.google.com/citations?user=Scholar_456',
            'is_active' => true,
        ]);
        ScientificMetric::query()->create([
            'platform' => 'web_of_science',
            'profile_url' => 'https://www.webofscience.com/wos/author/search',
            'is_active' => false,
        ]);

        $this->artisan('scientific-metrics:refresh')
            ->expectsOutput('Queued 2 scientific metric profile refresh(es).')
            ->assertExitCode(0);

        Queue::assertPushedTimes(RefreshScientificMetricJob::class, 2);
        $this->assertDatabaseHas('scientific_metrics', [
            'platform' => 'scopus',
            'refresh_status' => ScientificMetric::REFRESH_QUEUED,
        ]);
        $this->assertDatabaseHas('scientific_metrics', [
            'platform' => 'web_of_science',
            'refresh_status' => ScientificMetric::REFRESH_FAILED,
        ]);
    }
}
