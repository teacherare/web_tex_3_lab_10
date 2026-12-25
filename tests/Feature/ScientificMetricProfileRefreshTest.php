<?php

namespace Tests\Feature;

use App\Ai\Agents\ScientificMetricExtractor;
use App\Jobs\RefreshScientificMetricJob;
use App\Models\ScientificMetric;
use App\Services\DetailedScientificMetricProfileSource;
use App\Services\GeminiModelFailover;
use App\Services\GeminiUrlContextInspector;
use App\Services\GoogleScholarMetricParser;
use App\Services\ScientificMetricProfilePage;
use App\Services\ScientificMetricProfileSource;
use App\Services\ScientificMetricRefreshService;
use App\Services\WebPageFetchException;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Response as HttpResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Providers\Tools\WebFetch;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Responses\StructuredTextResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ScientificMetricProfileRefreshTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('verifiedPlatformResponses')]
    public function test_refresh_saves_only_source_verified_fields_for_each_platform(
        string $platform,
        string $profileUrl,
        string $profileContent,
        array $responseData,
        array $expectedMetrics,
    ): void {
        Http::preventStrayRequests();
        $this->configureGeminiModels();
        $this->travelTo('2026-04-04 10:00:00');
        $this->bindProfileContent($profileContent);

        $metric = ScientificMetric::query()->create([
            'platform' => $platform,
            'profile_url' => $profileUrl,
            'refresh_status' => ScientificMetric::REFRESH_QUEUED,
            'is_active' => false,
        ]);
        $expectedProfileIdentifier = ScientificMetric::profileIdentifier($platform, $profileUrl);

        ScientificMetricExtractor::fake(function (string $prompt) use ($responseData, $profileUrl, $platform): array {
            $this->assertTrue(str_contains($prompt, $profileUrl));
            $this->assertFalse(str_contains($prompt, 'https://untrusted.example/'));

            $tools = (new ScientificMetricExtractor($profileUrl, $platform))->tools();
            $this->assertSame([], $tools);

            return $responseData;
        });

        $this->runJob($metric, $expectedProfileIdentifier);

        $metric->refresh();

        $this->assertSame(
            ScientificMetric::REFRESH_SUCCEEDED,
            $metric->refresh_status,
            $metric->last_error ?? 'No refresh error was recorded.',
        );
        $this->assertTrue($metric->is_active);
        $this->assertSame($expectedProfileIdentifier, $metric->verified_profile_identifier);
        $this->assertSame('2026-04-04', $metric->metrics_date->format('Y-m-d'));
        $this->assertNotNull($metric->last_successful_at);
        $this->assertNull($metric->last_error);

        foreach ($expectedMetrics as $field => $expectedValue) {
            $this->assertSame($expectedValue, $metric->{$field});
        }
    }

    public static function verifiedPlatformResponses(): array
    {
        return [
            'Google Scholar All citations, h-index, and i10-index' => [
                'google_scholar',
                'https://scholar.google.com/citations?user=Scholar_123',
                "Google Scholar\nCitations All 140\nh-index 8\ni10-index All 6\nCitations per year 2024 25",
                [
                    'platform' => 'google_scholar',
                    'platform_evidence' => 'Google Scholar',
                    'documents_count' => 42,
                    'documents_count_evidence' => 'Documents 42',
                    'citations_count' => 140,
                    'citations_count_evidence' => 'Citations All 140',
                    'h_index' => 8,
                    'h_index_evidence' => 'h-index 8',
                    'i10_index' => 6,
                    'i10_index_evidence' => 'i10-index All 6',
                    'yearly_citations' => [[
                        'year' => 2024,
                        'year_evidence' => 'Citations per year 2024',
                        'citations_count' => 25,
                        'citations_count_evidence' => 'Citations per year 2024 25',
                    ]],
                ],
                [
                    'documents_count' => null,
                    'citations_count' => 140,
                    'h_index' => 8,
                    'i10_index' => 6,
                    'yearly_citations' => [['year' => 2024, 'citations_count' => 25]],
                ],
            ],
            'Web of Science sum of times cited, not citing articles' => [
                'web_of_science',
                'https://www.webofscience.com/wos/author/record/A-1234-2022',
                "Web of Science\nPublications in Web of Science 42\nSum of Times Cited 140\nCiting Articles 90\nh-index 8\nCitations per year 2024 25",
                [
                    'platform' => 'web_of_science',
                    'platform_evidence' => 'Web of Science',
                    'documents_count' => 42,
                    'documents_count_evidence' => 'Publications in Web of Science 42',
                    'citations_count' => 140,
                    'citations_count_evidence' => 'Sum of Times Cited 140',
                    'h_index' => 8,
                    'h_index_evidence' => 'h-index 8',
                    'i10_index' => 6,
                    'i10_index_evidence' => 'i10-index 6',
                    'yearly_citations' => [[
                        'year' => 2024,
                        'year_evidence' => 'Citations per year 2024',
                        'citations_count' => 25,
                        'citations_count_evidence' => 'Citations per year 2024 25',
                    ]],
                ],
                [
                    'documents_count' => 42,
                    'citations_count' => 140,
                    'h_index' => 8,
                    'i10_index' => null,
                    'yearly_citations' => [['year' => 2024, 'citations_count' => 25]],
                ],
            ],
        ];
    }

    public function test_platform_mismatch_preserves_previously_verified_values(): void
    {
        Http::preventStrayRequests();
        $this->configureGeminiModels();
        $profileUrl = 'https://www.webofscience.com/wos/author/record/A-1234-2022';
        $this->bindProfileContent("Web of Science\nPublications in Web of Science 12\nSum of Times Cited 34\nh-index 5");

        $metric = ScientificMetric::query()->create([
            'platform' => 'web_of_science',
            'profile_url' => $profileUrl,
            'verified_profile_identifier' => 'web_of_science:A-1234-2022',
            'refresh_status' => ScientificMetric::REFRESH_QUEUED,
            'documents_count' => 12,
            'citations_count' => 34,
            'h_index' => 5,
            'is_active' => true,
            'last_successful_at' => '2026-03-01 10:00:00',
        ]);

        ScientificMetricExtractor::fake([[
            'platform' => 'google_scholar',
            'platform_evidence' => 'Google Scholar',
            'documents_count' => null,
            'documents_count_evidence' => null,
            'citations_count' => 999,
            'citations_count_evidence' => 'Citations All 999',
            'h_index' => 99,
            'h_index_evidence' => 'h-index 99',
            'i10_index' => 9,
            'i10_index_evidence' => 'i10-index All 9',
            'yearly_citations' => null,
        ]]);

        $this->runJob($metric, 'web_of_science:A-1234-2022');

        $metric->refresh();

        $this->assertSame(12, $metric->documents_count);
        $this->assertSame(34, $metric->citations_count);
        $this->assertSame(5, $metric->h_index);
        $this->assertTrue($metric->is_active);
        $this->assertSame(ScientificMetric::REFRESH_FAILED, $metric->refresh_status);
        $this->assertSame('2026-03-01 10:00:00', $metric->last_successful_at->format('Y-m-d H:i:s'));
        $this->assertSame(
            __('The platform shown on the profile does not match the submitted profile URL.'),
            $metric->last_error,
        );
    }

    public function test_unverified_ai_values_are_not_saved_and_existing_values_remain_unchanged(): void
    {
        Http::preventStrayRequests();
        $this->configureGeminiModels();
        $profileUrl = 'https://www.webofscience.com/wos/author/record/A-1234-2022';
        $this->bindProfileContent("Web of Science\nPublications in Web of Science 12\nSum of Times Cited 34\nh-index 5");

        $metric = ScientificMetric::query()->create([
            'platform' => 'web_of_science',
            'profile_url' => $profileUrl,
            'verified_profile_identifier' => 'web_of_science:A-1234-2022',
            'refresh_status' => ScientificMetric::REFRESH_QUEUED,
            'documents_count' => 12,
            'citations_count' => 34,
            'h_index' => 5,
            'is_active' => true,
        ]);

        ScientificMetricExtractor::fake([[
            'platform' => 'web_of_science',
            'platform_evidence' => 'Web of Science',
            'documents_count' => 99,
            'documents_count_evidence' => 'Publications in Web of Science 99',
            'citations_count' => 999,
            'citations_count_evidence' => 'Sum of Times Cited 999',
            'h_index' => 99,
            'h_index_evidence' => 'h-index 99',
            'i10_index' => null,
            'i10_index_evidence' => null,
            'yearly_citations' => null,
        ]]);

        $this->runJob($metric, 'web_of_science:A-1234-2022');

        $metric->refresh();

        $this->assertSame(12, $metric->documents_count);
        $this->assertSame(34, $metric->citations_count);
        $this->assertSame(5, $metric->h_index);
        $this->assertTrue($metric->is_active);
        $this->assertSame(ScientificMetric::REFRESH_FAILED, $metric->refresh_status);
        $this->assertSame(
            __('No source-verified metrics were found on the profile page.'),
            $metric->last_error,
        );
    }

    public function test_profile_retrieval_failure_preserves_existing_values_and_records_reason(): void
    {
        Http::preventStrayRequests();
        Log::spy();
        $profileUrl = 'https://scholar.google.com/citations?user=Scholar_123';

        $this->instance(ScientificMetricProfileSource::class, new class implements ScientificMetricProfileSource
        {
            public function retrieve(ScientificMetric $metric): string
            {
                throw new WebPageFetchException('The profile page is access-restricted.', 403);
            }
        });

        $metric = ScientificMetric::query()->create([
            'platform' => 'google_scholar',
            'profile_url' => $profileUrl,
            'verified_profile_identifier' => 'google_scholar:Scholar_123',
            'refresh_status' => ScientificMetric::REFRESH_QUEUED,
            'documents_count' => 12,
            'citations_count' => 34,
            'h_index' => 5,
            'is_active' => true,
        ]);

        ScientificMetricExtractor::fake()->preventStrayPrompts();

        $this->runJob($metric, 'google_scholar:Scholar_123');

        $metric->refresh();

        $this->assertSame(12, $metric->documents_count);
        $this->assertSame(34, $metric->citations_count);
        $this->assertSame(5, $metric->h_index);
        $this->assertTrue($metric->is_active);
        $this->assertSame(ScientificMetric::REFRESH_FAILED, $metric->refresh_status);
        $this->assertSame('The profile page is access-restricted.', $metric->last_error);
        ScientificMetricExtractor::assertNeverPrompted();
        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(fn (string $message, array $context): bool => $message === 'Scientific metrics profile retrieval diagnostic'
                && $context['platform'] === 'google_scholar'
                && $context['http_status'] === 403
                && $context['url_context_used'] === false
                && $context['failure_reason'] === 'http_access_restricted');
    }

    public function test_url_context_is_not_offered_to_an_unlisted_gemini_model(): void
    {
        config([
            'services.gemini.model' => 'unsupported-model',
            'services.gemini.fallback_model' => 'gemini-3.1-flash-lite',
        ]);

        $agent = new ScientificMetricExtractor(
            'https://scholar.google.com/citations?user=Scholar_123',
            'google_scholar',
            true,
        );

        $this->assertSame([], $agent->tools());
    }

    public function test_url_context_is_only_offered_for_authorized_google_scholar_fallbacks(): void
    {
        $this->configureGeminiModels();

        $scholarAgent = new ScientificMetricExtractor(
            'https://scholar.google.com/citations?user=Scholar_123',
            'google_scholar',
            true,
        );
        $scopusAgent = new ScientificMetricExtractor(
            'https://www.scopus.com/authid/detail.uri?authorId=123',
            'scopus',
            true,
        );

        $this->assertInstanceOf(WebFetch::class, $scholarAgent->tools()[0]);
        $this->assertSame([], $scopusAgent->tools());
        $this->assertSame([], (new ScientificMetricExtractor(
            'https://scholar.google.com/citations?user=Scholar_123',
            'google_scholar',
        ))->tools());
    }

    public function test_google_scholar_dom_metrics_are_saved_from_the_matching_profile_html(): void
    {
        Http::preventStrayRequests();
        $this->travelTo('2026-04-04 10:00:00');
        $profileUrl = 'https://scholar.google.com/citations?user=Scholar_123&hl=en';
        $html = <<<'HTML'
            <html>
                <body>
                    <a href="/citations?user=Scholar_123&view_op=list_works">Author profile</a>
                    <table id="gsc_rsb_st">
                        <tr><th></th><th>Все</th><th>Начиная с 2021 г.</th></tr>
                        <tr><td>Статистика цитирования</td><td>140</td><td>40</td></tr>
                        <tr><td>h-индекс</td><td>8</td><td>4</td></tr>
                        <tr><td>i10-индекс</td><td>6</td><td>2</td></tr>
                    </table>
                </body>
            </html>
            HTML;
        $parser = app(GoogleScholarMetricParser::class);
        $this->assertTrue($parser->confirmsProfile($html, 'google_scholar:Scholar_123'));
        $this->assertSame(140, $parser->extract($html)['citations_count']);

        $this->bindDetailedProfilePage($profileUrl, $html, '');
        $metric = ScientificMetric::query()->create([
            'platform' => 'google_scholar',
            'profile_url' => $profileUrl,
            'refresh_status' => ScientificMetric::REFRESH_QUEUED,
            'is_active' => false,
        ]);
        ScientificMetricExtractor::fake()->preventStrayPrompts();

        $this->runJob($metric, 'google_scholar:Scholar_123');

        $metric->refresh();

        $this->assertSame(ScientificMetric::REFRESH_SUCCEEDED, $metric->refresh_status);
        $this->assertSame(140, $metric->citations_count);
        $this->assertSame(8, $metric->h_index);
        $this->assertSame(6, $metric->i10_index);
        $this->assertNull($metric->documents_count);
        $this->assertTrue($metric->is_active);
        ScientificMetricExtractor::assertNeverPrompted();
    }

    public function test_url_context_result_must_match_the_profile_and_report_success(): void
    {
        $profileUrl = 'https://scholar.google.com/citations?user=Scholar_123&hl=en';
        $response = new HttpResponse(new GuzzleResponse(200, [], json_encode([
            'steps' => [[
                'type' => 'url_context_result',
                'url_context_result' => [[
                    'url' => 'https://scholar.google.com/citations?user=Scholar_123',
                    'status' => 'success',
                ]],
            ]],
        ])));
        $inspector = app(GeminiUrlContextInspector::class);

        $this->assertSame(
            ['used' => true, 'status' => 'success'],
            $inspector->inspect($response, $profileUrl, 'google_scholar'),
        );

        $mismatchedResponse = new HttpResponse(new GuzzleResponse(200, [], json_encode([
            'steps' => [[
                'type' => 'url_context_result',
                'url_context_result' => [[
                    'url' => 'https://scholar.google.com/citations?user=DifferentProfile',
                    'status' => 'success',
                ]],
            ]],
        ])));

        $this->assertSame(
            ['used' => false, 'status' => 'not_invoked_or_profile_not_matched'],
            $inspector->inspect($mismatchedResponse, $profileUrl, 'google_scholar'),
        );

        $blockedResponse = new HttpResponse(new GuzzleResponse(200, [], json_encode([
            'steps' => [[
                'type' => 'url_context_result',
                'url_context_result' => [[
                    'url' => $profileUrl,
                    'status' => 'unsafe',
                ]],
            ]],
        ])));

        $this->assertSame(
            ['used' => true, 'status' => 'unsafe'],
            $inspector->inspect($blockedResponse, $profileUrl, 'google_scholar'),
        );
    }

    public function test_http_without_metrics_falls_back_to_confirmed_url_context_and_raw_citation_evidence(): void
    {
        Http::preventStrayRequests();
        Log::spy();
        $this->configureGeminiModels();
        $profileUrl = 'https://scholar.google.com/citations?user=Scholar_123&hl=en';
        $html = '<a href="/citations?user=Scholar_123&view_op=list_works">Scholar profile</a><main>Profile</main>';
        $this->bindDetailedProfilePage($profileUrl, $html, 'Profile page contains no readable metric values.');
        $metric = ScientificMetric::query()->create([
            'platform' => 'google_scholar',
            'profile_url' => $profileUrl,
            'refresh_status' => ScientificMetric::REFRESH_QUEUED,
            'is_active' => false,
        ]);
        $data = [
            'platform' => 'google_scholar',
            'platform_evidence' => 'Google Scholar',
            'documents_count' => null,
            'documents_count_evidence' => null,
            'citations_count' => 140,
            'citations_count_evidence' => 'Citations All 140',
            'h_index' => 8,
            'h_index_evidence' => 'h-index 8',
            'i10_index' => 6,
            'i10_index_evidence' => 'i10-index All 6',
            'yearly_citations' => null,
        ];
        $responseText = json_encode($data, JSON_THROW_ON_ERROR);
        $rawResponse = new HttpResponse(new GuzzleResponse(200, [], json_encode([
            'steps' => [
                [
                    'type' => 'url_context_result',
                    'url_context_result' => [[
                        'url' => $profileUrl,
                        'status' => 'success',
                    ]],
                ],
                [
                    'type' => 'model_output',
                    'content' => [],
                    'annotations' => [[
                        'type' => 'url_citation',
                        'url' => $profileUrl,
                        'start_index' => 0,
                        'end_index' => mb_strlen($responseText, 'UTF-8'),
                    ]],
                ],
            ],
        ], JSON_THROW_ON_ERROR)));

        ScientificMetricExtractor::fake(function () use ($data, $responseText, $rawResponse): StructuredTextResponse {
            return (new StructuredTextResponse(
                $data,
                $responseText,
                new TextUsage,
                new Meta('gemini', 'gemini-4-hydrogen'),
            ))->withRawResponse($rawResponse);
        });

        $this->runJob($metric, 'google_scholar:Scholar_123');

        $metric->refresh();

        $this->assertSame(ScientificMetric::REFRESH_SUCCEEDED, $metric->refresh_status);
        $this->assertSame(140, $metric->citations_count);
        $this->assertSame(8, $metric->h_index);
        $this->assertSame(6, $metric->i10_index);
        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(fn (string $message, array $context): bool => $message === 'Scientific metrics profile retrieval diagnostic'
                && $context['platform'] === 'google_scholar'
                && $context['http_status'] === 200
                && $context['url_context_used'] === true
                && $context['url_context_status'] === 'success'
                && $context['model'] === 'gemini-4-hydrogen'
                && $context['failure_reason'] === 'none'
                && ! array_key_exists('profile_url', $context));
    }

    public function test_scopus_automation_is_not_sent_to_gemini_without_platform_authorization(): void
    {
        Http::preventStrayRequests();
        $profileUrl = 'https://www.scopus.com/authid/detail.uri?authorId=123';
        $this->bindProfileContent('Scopus Documents 42 Citations 140 h-index 8');
        $metric = ScientificMetric::query()->create([
            'platform' => 'scopus',
            'profile_url' => $profileUrl,
            'refresh_status' => ScientificMetric::REFRESH_QUEUED,
            'is_active' => false,
        ]);
        ScientificMetricExtractor::fake()->preventStrayPrompts();

        $this->runJob($metric, 'scopus:123');

        $metric->refresh();

        $this->assertSame(ScientificMetric::REFRESH_FAILED, $metric->refresh_status);
        $this->assertSame(
            __('Automated Scopus profile processing is disabled until its terms authorize it.'),
            $metric->last_error,
        );
        Http::assertNothingSent();
        ScientificMetricExtractor::assertNeverPrompted();
    }

    private function bindProfileContent(string $content): void
    {
        $this->instance(ScientificMetricProfileSource::class, new class($content) implements ScientificMetricProfileSource
        {
            public function __construct(private string $content) {}

            public function retrieve(ScientificMetric $metric): string
            {
                return $this->content;
            }
        });
    }

    private function bindDetailedProfilePage(string $profileUrl, string $html, string $content): void
    {
        $this->instance(ScientificMetricProfileSource::class, new class($profileUrl, $html, $content) implements DetailedScientificMetricProfileSource
        {
            public function __construct(
                private string $profileUrl,
                private string $html,
                private string $content,
            ) {}

            public function retrieve(ScientificMetric $metric): string
            {
                return $this->content;
            }

            public function retrievePage(ScientificMetric $metric): ScientificMetricProfilePage
            {
                return new ScientificMetricProfilePage(200, $this->profileUrl, $this->html, $this->content);
            }
        });
    }

    private function runJob(ScientificMetric $metric, ?string $profileIdentifier): void
    {
        (new RefreshScientificMetricJob($metric->id, $profileIdentifier ?? ''))
            ->handle(
                app(ScientificMetricRefreshService::class),
                app(ScientificMetricProfileSource::class),
                app(GeminiModelFailover::class),
            );
    }

    private function configureGeminiModels(): void
    {
        config([
            'services.gemini.model' => 'gemini-4-hydrogen',
            'services.gemini.fallback_model' => 'gemini-3.1-flash-lite',
        ]);
    }
}
