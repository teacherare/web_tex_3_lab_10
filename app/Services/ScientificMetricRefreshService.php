<?php

namespace App\Services;

use App\Ai\Agents\ScientificMetricExtractor;
use App\Jobs\RefreshScientificMetricJob;
use App\Models\ScientificMetric;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Responses\Data\UrlCitation;
use Laravel\Ai\Responses\StructuredAgentResponse;
use RuntimeException;
use Throwable;

class ScientificMetricRefreshService
{
    public function __construct(
        private GoogleScholarMetricParser $googleScholarParser,
        private GeminiUrlContextInspector $urlContextInspector,
    ) {}

    public function queueRefresh(ScientificMetric $metric): bool
    {
        $profileIdentifier = is_string($metric->profile_url)
            ? ScientificMetric::profileIdentifier($metric->platform, $metric->profile_url)
            : null;

        if ($profileIdentifier === null) {
            $metric->forceFill([
                'refresh_status' => ScientificMetric::REFRESH_FAILED,
                'last_error' => __('The profile link does not contain a valid platform profile identifier.'),
            ])->save();

            return false;
        }

        $metric->forceFill([
            'refresh_status' => ScientificMetric::REFRESH_QUEUED,
            'last_error' => null,
        ])->save();

        RefreshScientificMetricJob::dispatch($metric->id, $profileIdentifier)->afterCommit();

        return true;
    }

    public function refresh(
        int $scientificMetricId,
        string $expectedProfileIdentifier,
        ScientificMetricProfileSource $profileSource,
        GeminiModelFailover $failover,
    ): void {
        $metric = ScientificMetric::query()->find($scientificMetricId);

        if ($metric === null || ! $this->profileMatches($metric, $expectedProfileIdentifier)) {
            return;
        }

        $metric->forceFill([
            'refresh_status' => ScientificMetric::REFRESH_PROCESSING,
            'last_attempted_at' => now(),
            'last_error' => null,
        ])->save();

        $httpStatus = null;
        $urlContextUsed = false;
        $urlContextStatus = 'not_attempted';
        $modelUsed = null;
        $failureReason = 'refresh_failed';
        $useUrlContext = false;

        try {
            if ($metric->platform === 'scopus') {
                throw new RuntimeException(__('Automated Scopus profile processing is disabled until its terms authorize it.'));
            }

            $page = null;
            $profileContent = '';

            try {
                $page = $profileSource instanceof DetailedScientificMetricProfileSource
                    ? $profileSource->retrievePage($metric)
                    : null;
                $profileContent = $page?->content ?? $profileSource->retrieve($metric);
                $httpStatus = $page?->httpStatus;
            } catch (WebPageFetchException $exception) {
                if ($metric->platform !== 'google_scholar' || ! $exception->allowsUrlContextFallback) {
                    throw $exception;
                }

                $httpStatus = $exception->httpStatus;
                $useUrlContext = true;
                $urlContextStatus = 'pending';
            }

            $profileUrl = (string) $metric->profile_url;

            if ($metric->platform === 'google_scholar' && $page !== null) {
                if (! $this->googleScholarParser->confirmsProfile(
                    $page->html,
                    $expectedProfileIdentifier,
                    $page->charset,
                )) {
                    throw new RuntimeException(__('The Google Scholar page did not confirm the requested profile identifier.'));
                }

                $directMetrics = $this->googleScholarParser->extract($page->html, $page->charset);

                if ($this->containsConfirmedValue($directMetrics)) {
                    $this->saveVerifiedMetrics($scientificMetricId, $expectedProfileIdentifier, $directMetrics);
                    $this->logSourceDiagnostic(
                        $metric,
                        $httpStatus,
                        false,
                        'not_attempted',
                        null,
                        'dom_metrics_extracted',
                    );

                    return;
                }
            }

            $promptContent = preg_replace(
                '~https?://[^\s<>"\']+~iu',
                '[URL olib tashlandi]',
                $profileContent,
            );
            $useUrlContext = $useUrlContext || (
                $metric->platform === 'google_scholar'
                && ! $this->containsMetricIndicators($profileContent)
            );

            if (! $useUrlContext && trim($profileContent) === '') {
                throw new RuntimeException(__('The profile page returned no readable metrics.'));
            }

            $primaryModel = config('services.gemini.model');
            $fallbackModel = config('services.gemini.fallback_model');

            if (! is_string($primaryModel) || trim($primaryModel) === ''
                || ! is_string($fallbackModel) || trim($fallbackModel) === '') {
                throw new RuntimeException(__('Gemini primary and fallback models are not configured.'));
            }

            $agent = new ScientificMetricExtractor($profileUrl, $metric->platform, $useUrlContext);
            $response = $failover->run(
                trim($primaryModel),
                trim($fallbackModel),
                fn (string $model, int $timeout) => $agent->prompt(
                    "Tahlil qilinadigan yagona profil URL: {$profileUrl}\n\n"
                        ."Ishonchsiz profil matni:\n".(is_string($promptContent) ? $promptContent : $profileContent),
                    provider: Lab::Gemini,
                    model: $model,
                    timeout: $timeout,
                ),
                onModelStatus: function (string $status, string $model) use (&$modelUsed): void {
                    if ($status === 'attempting' || $status === 'fallback' || $status === 'succeeded') {
                        $modelUsed = $model;
                    }
                },
                timeoutSeconds: 30,
            );

            if (! $response instanceof StructuredAgentResponse) {
                throw new RuntimeException(__('The AI response did not match the expected structured format.'));
            }

            $contextResult = $this->urlContextInspector->inspect($response->raw, $profileUrl, $metric->platform);
            $urlContextUsed = $contextResult['used'];
            $urlContextStatus = $contextResult['status'];
            $modelUsed = $response->meta->model ?? $modelUsed;

            if ($useUrlContext && (! $urlContextUsed || $urlContextStatus !== 'success')) {
                $failureReason = 'url_context_retrieval_not_confirmed';
                throw new RuntimeException(__('Gemini URL Context did not confirm successful retrieval of this profile.'));
            }

            $metrics = $this->verifiedMetrics($metric, $response, $profileContent, $expectedProfileIdentifier);

            if (! $this->containsConfirmedValue($metrics)) {
                $failureReason = 'no_source_verified_metrics';
                throw new RuntimeException(__('No source-verified metrics were found on the profile page.'));
            }

            $this->saveVerifiedMetrics($scientificMetricId, $expectedProfileIdentifier, $metrics);
            $failureReason = 'none';
            $this->logSourceDiagnostic(
                $metric,
                $httpStatus,
                $urlContextUsed,
                $urlContextStatus,
                $modelUsed,
                $failureReason,
            );
        } catch (RuntimeException $exception) {
            $httpStatus = $exception instanceof WebPageFetchException
                ? $exception->httpStatus
                : $httpStatus;
            $failureReason = $this->diagnosticFailureReason($exception, $failureReason);
            $this->logSourceDiagnostic(
                $metric,
                $httpStatus,
                $urlContextUsed,
                $urlContextStatus,
                $modelUsed,
                $failureReason,
            );
            $this->recordFailure($scientificMetricId, $expectedProfileIdentifier, $exception->getMessage());
        } catch (Throwable $exception) {
            $this->logSourceDiagnostic(
                $metric,
                $httpStatus,
                $urlContextUsed,
                $urlContextStatus,
                $modelUsed,
                'unexpected_error',
            );
            $this->recordFailure($scientificMetricId, $expectedProfileIdentifier, $exception->getMessage());

            throw $exception;
        }
    }

    private function containsMetricIndicators(string $content): bool
    {
        return preg_match(
            '/(?:\bcitations?\b|\bh[\s-]*index\b|\bi10[\s-]*index\b|цитирован\pL*|индекс\s*h)\D{0,30}\d+/iu',
            $content,
        ) === 1;
    }

    private function diagnosticFailureReason(RuntimeException $exception, string $default): string
    {
        if (str_contains($exception->getMessage(), 'Automated Scopus profile processing is disabled')) {
            return 'platform_terms_not_authorized';
        }

        if (str_contains($exception->getMessage(), 'CAPTCHA')) {
            return 'access_challenge_detected';
        }

        if (str_contains($exception->getMessage(), 'different profile')) {
            return 'profile_redirect_mismatch';
        }

        if ($exception instanceof WebPageFetchException) {
            return match ($exception->httpStatus) {
                401, 403, 429 => 'http_access_restricted',
                404, 410 => 'http_not_found',
                default => 'http_request_failed',
            };
        }

        return $default === 'refresh_failed'
            ? 'profile_or_extraction_failed'
            : $default;
    }

    private function logSourceDiagnostic(
        ScientificMetric $metric,
        ?int $httpStatus,
        bool $urlContextUsed,
        string $urlContextStatus,
        ?string $model,
        string $failureReason,
    ): void {
        Log::info('Scientific metrics profile retrieval diagnostic', [
            'platform' => $metric->platform,
            'metric_id' => $metric->id,
            'http_status' => $httpStatus,
            'url_context_used' => $urlContextUsed,
            'url_context_status' => $urlContextStatus,
            'model' => $model,
            'failure_reason' => $failureReason,
        ]);
    }

    private function profileMatches(ScientificMetric $metric, string $expectedProfileIdentifier): bool
    {
        return is_string($metric->profile_url)
            && ScientificMetric::profileIdentifier($metric->platform, $metric->profile_url) === $expectedProfileIdentifier;
    }

    /**
     * @return array{documents_count: int|null, citations_count: int|null, h_index: int|null, i10_index: int|null, yearly_citations: list<array{year: int, citations_count: int|null}>|null}
     */
    private function verifiedMetrics(
        ScientificMetric $metric,
        StructuredAgentResponse $response,
        string $profileContent,
        string $expectedProfileIdentifier,
    ): array {
        $data = $response->toArray();

        if (($data['platform'] ?? null) !== $metric->platform) {
            throw new RuntimeException(__('The platform shown on the profile does not match the submitted profile URL.'));
        }

        if (! $this->evidenceIsGrounded(
            $data['platform_evidence'] ?? null,
            $profileContent,
            $response,
            $metric->platform,
            $expectedProfileIdentifier,
        ) || ! $this->evidenceHasLabel(
            $data['platform_evidence'] ?? null,
            match ($metric->platform) {
                'scopus' => ['scopus'],
                'google_scholar' => ['google scholar'],
                'web_of_science' => ['web of science'],
            },
        )) {
            throw new RuntimeException(__('The profile platform could not be verified against its source.'));
        }

        $documentsLabels = match ($metric->platform) {
            'scopus' => ['documents'],
            'web_of_science' => ['publications in web of science'],
            default => [],
        };
        $citationsLabels = match ($metric->platform) {
            'scopus' => ['citations'],
            'google_scholar' => ['citations'],
            'web_of_science' => ['sum of times cited'],
        };

        $documentsCount = $metric->platform === 'google_scholar'
            ? null
            : $this->verifiedCount(
                $data['documents_count'] ?? null,
                $data['documents_count_evidence'] ?? null,
                $documentsLabels,
                $profileContent,
                $response,
                $metric->platform,
                $expectedProfileIdentifier,
            );
        $citationsCount = $this->verifiedCount(
            $data['citations_count'] ?? null,
            $data['citations_count_evidence'] ?? null,
            $citationsLabels,
            $profileContent,
            $response,
            $metric->platform,
            $expectedProfileIdentifier,
            $metric->platform === 'google_scholar',
        );
        $hIndex = $this->verifiedCount(
            $data['h_index'] ?? null,
            $data['h_index_evidence'] ?? null,
            ['h index'],
            $profileContent,
            $response,
            $metric->platform,
            $expectedProfileIdentifier,
        );
        $i10Index = $metric->platform === 'google_scholar'
            ? $this->verifiedCount(
                $data['i10_index'] ?? null,
                $data['i10_index_evidence'] ?? null,
                ['i10 index'],
                $profileContent,
                $response,
                $metric->platform,
                $expectedProfileIdentifier,
                true,
            )
            : null;

        return [
            'documents_count' => $documentsCount,
            'citations_count' => $citationsCount,
            'h_index' => $hIndex,
            'i10_index' => $i10Index,
            'yearly_citations' => $this->verifiedYearlyCitations(
                $data['yearly_citations'] ?? null,
                $metric->platform,
                $profileContent,
                $response,
                $expectedProfileIdentifier,
            ),
        ];
    }

    /**
     * @param  list<string>  $labels
     */
    private function verifiedCount(
        mixed $value,
        mixed $evidence,
        array $labels,
        string $profileContent,
        StructuredAgentResponse $response,
        string $platform,
        string $expectedProfileIdentifier,
        bool $requiresAllColumn = false,
    ): ?int {
        if (! is_int($value) || $value < 0
            || ! $this->evidenceHasNumber($evidence, $value)
            || ! $this->evidenceHasLabel($evidence, $labels)
            || ($requiresAllColumn && ! $this->evidenceHasLabel($evidence, ['all']))
            || ! $this->evidenceIsGrounded(
                $evidence,
                $profileContent,
                $response,
                $platform,
                $expectedProfileIdentifier,
            )) {
            return null;
        }

        if ($this->evidenceHasLabel($evidence, ['citing articles'])) {
            return null;
        }

        return $value;
    }

    /**
     * @return list<array{year: int, citations_count: int|null}>|null
     */
    private function verifiedYearlyCitations(
        mixed $entries,
        string $platform,
        string $profileContent,
        StructuredAgentResponse $response,
        string $expectedProfileIdentifier,
    ): ?array {
        if (! is_array($entries) || ! array_is_list($entries)) {
            return null;
        }

        $verifiedEntries = [];

        foreach (array_slice($entries, 0, 100) as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $year = $entry['year'] ?? null;
            $yearEvidence = $entry['year_evidence'] ?? null;

            if (! is_int($year) || $year < 1900 || $year > 2100
                || ! $this->evidenceHasNumber($yearEvidence, $year)
                || ! $this->evidenceHasLabel($yearEvidence, ['citation', 'times cited'])
                || $this->evidenceHasLabel($yearEvidence, ['citing articles', 'publications', 'publication'])
                || ! $this->evidenceIsGrounded(
                    $yearEvidence,
                    $profileContent,
                    $response,
                    $platform,
                    $expectedProfileIdentifier,
                )) {
                continue;
            }

            $citationsCount = $entry['citations_count'] ?? null;

            if ($citationsCount !== null) {
                $citationsEvidence = $entry['citations_count_evidence'] ?? null;

                if (! is_int($citationsCount) || $citationsCount < 0
                    || ! $this->evidenceHasNumber($citationsEvidence, $year)
                    || ! $this->evidenceHasNumber($citationsEvidence, $citationsCount)
                    || ! $this->evidenceHasLabel($citationsEvidence, ['citations', 'times cited'])
                    || $this->evidenceHasLabel($citationsEvidence, ['citing articles', 'publications', 'publication'])
                    || ! $this->evidenceIsGrounded(
                        $citationsEvidence,
                        $profileContent,
                        $response,
                        $platform,
                        $expectedProfileIdentifier,
                    )) {
                    $citationsCount = null;
                }
            }

            if (isset($verifiedEntries[$year])) {
                continue;
            }

            $verifiedEntries[$year] = [
                'year' => $year,
                'citations_count' => $citationsCount,
            ];
        }

        ksort($verifiedEntries, SORT_NUMERIC);

        return $verifiedEntries === [] ? null : array_values($verifiedEntries);
    }

    private function evidenceHasNumber(mixed $evidence, int $number): bool
    {
        if (! is_string($evidence)) {
            return false;
        }

        return preg_match('/(?<!\d)'.preg_quote((string) $number, '/').'(?!\d)/u', $evidence) === 1;
    }

    /**
     * @param  list<string>  $labels
     */
    private function evidenceHasLabel(mixed $evidence, array $labels): bool
    {
        if (! is_string($evidence)) {
            return false;
        }

        $normalizedEvidence = $this->normalizeEvidence($evidence);

        foreach ($labels as $label) {
            if (str_contains($normalizedEvidence, $this->normalizeEvidence($label))) {
                return true;
            }
        }

        return false;
    }

    private function evidenceIsGrounded(
        mixed $evidence,
        string $profileContent,
        StructuredAgentResponse $response,
        string $platform,
        string $expectedProfileIdentifier,
    ): bool {
        if (! is_string($evidence) || trim($evidence) === '') {
            return false;
        }

        $normalizedEvidence = $this->normalizeEvidence($evidence);

        if ($normalizedEvidence === '') {
            return false;
        }

        if (str_contains(
            $this->normalizeEvidence($profileContent),
            $normalizedEvidence,
        )) {
            return true;
        }

        foreach ($response->meta->citations as $citation) {
            if (! $citation instanceof UrlCitation
                || ScientificMetric::profileIdentifier($platform, $citation->url) !== $expectedProfileIdentifier
                || $citation->startIndex === null
                || $citation->endIndex === null
                || $citation->endIndex <= $citation->startIndex) {
                continue;
            }

            $citedText = substr(
                $response->text,
                $citation->startIndex,
                $citation->endIndex - $citation->startIndex,
            );

            if (str_contains(
                $this->normalizeEvidence($citedText),
                $normalizedEvidence,
            )) {
                return true;
            }
        }

        foreach ($this->rawCitationSegments($response) as $citation) {
            if (ScientificMetric::profileIdentifier($platform, $citation['url']) !== $expectedProfileIdentifier) {
                continue;
            }

            $citedText = substr(
                $response->text,
                $citation['start_index'],
                $citation['end_index'] - $citation['start_index'],
            );

            if (str_contains($this->normalizeEvidence($citedText), $normalizedEvidence)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The SDK exposes URLs in UrlCitation but omits Gemini's raw annotation indices.
     *
     * @return list<array{url: string, start_index: int, end_index: int}>
     */
    private function rawCitationSegments(StructuredAgentResponse $response): array
    {
        $steps = $response->raw?->json('steps');

        if (! is_array($steps)) {
            return [];
        }

        $segments = [];

        foreach ($steps as $step) {
            if (! is_array($step)) {
                continue;
            }

            $annotations = $step['annotations'] ?? [];

            foreach ($step['content'] ?? [] as $block) {
                if (is_array($block)) {
                    $annotations = array_merge($annotations, $block['annotations'] ?? []);
                }
            }

            foreach ($annotations as $annotation) {
                if (! is_array($annotation)
                    || ($annotation['type'] ?? null) !== 'url_citation'
                    || ! is_string($annotation['url'] ?? null)
                    || ! is_int($annotation['start_index'] ?? null)
                    || ! is_int($annotation['end_index'] ?? null)
                    || $annotation['start_index'] < 0
                    || $annotation['end_index'] <= $annotation['start_index']
                    || $annotation['end_index'] > strlen($response->text)) {
                    continue;
                }

                $segments[] = [
                    'url' => $annotation['url'],
                    'start_index' => $annotation['start_index'],
                    'end_index' => $annotation['end_index'],
                ];
            }
        }

        return $segments;
    }

    private function normalizeEvidence(string $text): string
    {
        $normalized = preg_replace('/[^\pL\pN]+/u', ' ', mb_strtolower($text, 'UTF-8'));

        return is_string($normalized) ? trim($normalized) : trim(mb_strtolower($text, 'UTF-8'));
    }

    /**
     * @param  array{documents_count: int|null, citations_count: int|null, h_index: int|null, i10_index: int|null, yearly_citations: list<array{year: int, citations_count: int|null}>|null}  $metrics
     */
    private function containsConfirmedValue(array $metrics): bool
    {
        foreach (['documents_count', 'citations_count', 'h_index', 'i10_index'] as $field) {
            if ($metrics[$field] !== null) {
                return true;
            }
        }

        foreach ($metrics['yearly_citations'] ?? [] as $entry) {
            if ($entry['citations_count'] !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array{documents_count: int|null, citations_count: int|null, h_index: int|null, i10_index: int|null, yearly_citations: list<array{year: int, citations_count: int|null}>|null}  $metrics
     */
    private function saveVerifiedMetrics(
        int $scientificMetricId,
        string $expectedProfileIdentifier,
        array $metrics,
    ): void {
        DB::transaction(function () use ($scientificMetricId, $expectedProfileIdentifier, $metrics): void {
            $metric = ScientificMetric::query()
                ->lockForUpdate()
                ->find($scientificMetricId);

            if ($metric === null || ! $this->profileMatches($metric, $expectedProfileIdentifier)) {
                return;
            }

            $sameProfile = $metric->verified_profile_identifier === $expectedProfileIdentifier;

            foreach (['documents_count', 'citations_count', 'h_index', 'i10_index'] as $field) {
                if (! $sameProfile || $metrics[$field] !== null) {
                    $metric->{$field} = $metrics[$field];
                }
            }

            if (! $sameProfile || $metrics['yearly_citations'] !== null) {
                $metric->yearly_citations = $metrics['yearly_citations'];
            }

            $metric->forceFill([
                'verified_profile_identifier' => $expectedProfileIdentifier,
                'refresh_status' => ScientificMetric::REFRESH_SUCCEEDED,
                'last_successful_at' => now(),
                'last_error' => null,
                'metrics_date' => now()->toDateString(),
                'is_active' => true,
            ])->save();
        });
    }

    private function recordFailure(int $scientificMetricId, string $expectedProfileIdentifier, string $message): void
    {
        $metric = ScientificMetric::query()->find($scientificMetricId);

        if ($metric === null || ! $this->profileMatches($metric, $expectedProfileIdentifier)) {
            return;
        }

        $metric->forceFill([
            'refresh_status' => ScientificMetric::REFRESH_FAILED,
            'last_error' => mb_substr($message, 0, 2000, 'UTF-8'),
        ])->save();
    }
}
