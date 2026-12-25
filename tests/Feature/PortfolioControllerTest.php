<?php

namespace Tests\Feature;

use App\Ai\Agents\ScientificMetricExtractor;
use App\Models\ScientificMetric;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortfolioControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_configured_profiles_but_only_displays_source_verified_metrics(): void
    {
        Http::preventStrayRequests();
        ScientificMetricExtractor::fake()->preventStrayPrompts();

        ScientificMetric::query()->create([
            'platform' => 'scopus',
            'profile_url' => 'https://www.scopus.com/authid/detail.uri?authorId=123',
            'verified_profile_identifier' => 'scopus:123',
            'refresh_status' => ScientificMetric::REFRESH_SUCCEEDED,
            'documents_count' => 42,
            'citations_count' => 140,
            'h_index' => 8,
            'yearly_citations' => [['year' => 2024, 'citations_count' => 25]],
            'last_successful_at' => '2026-04-04 10:00:00',
            'is_active' => true,
        ]);
        ScientificMetric::query()->create([
            'platform' => 'google_scholar',
            'profile_url' => 'https://scholar.google.com/citations?user=Scholar_456',
            'refresh_status' => ScientificMetric::REFRESH_FAILED,
            'citations_count' => 10,
            'is_active' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Scopus')
            ->assertSee('42')
            ->assertSee('140')
            ->assertSee('scientific-metric-chart-scopus')
            ->assertSee('chart.js@4.4.7')
            ->assertSee("type: 'bar'", false)
            ->assertSee('2026-04-04')
            ->assertSee('Scholar_456')
            ->assertSee(__('Update failed'))
            ->assertSee(__('Verified metrics are not available yet.'))
            ->assertDontSee('>10</dd>', false);

        ScientificMetricExtractor::assertNeverPrompted();
    }

    public function test_homepage_hides_metrics_verified_for_a_different_profile_identifier(): void
    {
        Http::preventStrayRequests();
        ScientificMetricExtractor::fake()->preventStrayPrompts();

        ScientificMetric::query()->create([
            'platform' => 'scopus',
            'profile_url' => 'https://www.scopus.com/authid/detail.uri?authorId=456',
            'verified_profile_identifier' => 'scopus:123',
            'refresh_status' => ScientificMetric::REFRESH_FAILED,
            'documents_count' => 999,
            'citations_count' => 999,
            'yearly_citations' => [['year' => 2025, 'citations_count' => 99]],
            'is_active' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('authorId=456')
            ->assertDontSee('>999</dd>', false)
            ->assertDontSee('scientific-metric-chart-scopus');

        ScientificMetricExtractor::assertNeverPrompted();
    }

    public function test_homepage_shows_available_statistics_without_a_chart_when_yearly_data_is_missing(): void
    {
        Http::preventStrayRequests();
        ScientificMetricExtractor::fake()->preventStrayPrompts();

        ScientificMetric::query()->create([
            'platform' => 'google_scholar',
            'profile_url' => 'https://scholar.google.com/citations?user=Scholar_456',
            'verified_profile_identifier' => 'google_scholar:Scholar_456',
            'refresh_status' => ScientificMetric::REFRESH_SUCCEEDED,
            'citations_count' => 140,
            'h_index' => 8,
            'i10_index' => 6,
            'yearly_citations' => null,
            'is_active' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Google Scholar')
            ->assertSee('140')
            ->assertSee(__('Publications'))
            ->assertSee(__('i10-index'))
            ->assertSee('scientific-metrics-title')
            ->assertDontSee('chart.js@4.4.7')
            ->assertDontSee('scientific-metric-chart-google_scholar');

        ScientificMetricExtractor::assertNeverPrompted();
    }
}
