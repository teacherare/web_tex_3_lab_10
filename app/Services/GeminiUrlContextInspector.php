<?php

namespace App\Services;

use App\Models\ScientificMetric;
use Illuminate\Http\Client\Response;

class GeminiUrlContextInspector
{
    /**
     * @return array{used: bool, status: string}
     */
    public function inspect(?Response $rawResponse, string $profileUrl, string $platform): array
    {
        $steps = $rawResponse?->json('steps');

        if (! is_array($steps)) {
            return ['used' => false, 'status' => 'not_returned'];
        }

        $expectedIdentifier = ScientificMetric::profileIdentifier($platform, $profileUrl);

        if ($expectedIdentifier === null) {
            return ['used' => false, 'status' => 'invalid_profile_url'];
        }

        foreach ($steps as $step) {
            if (! is_array($step) || ($step['type'] ?? null) !== 'url_context_result') {
                continue;
            }

            $results = $step['url_context_result'] ?? [];
            if (is_array($results) && ! array_is_list($results)) {
                foreach (['urls', 'results', 'url_context_results'] as $collectionKey) {
                    if (is_array($results[$collectionKey] ?? null)) {
                        $results = $results[$collectionKey];
                        break;
                    }
                }
            }

            $results = is_array($results) && array_is_list($results) ? $results : [$results];

            foreach ($results as $result) {
                $resultUrl = is_array($result)
                    ? ($result['url'] ?? $result['retrieved_url'] ?? $result['uri'] ?? null)
                    : null;

                if (! is_string($resultUrl)
                    || ScientificMetric::profileIdentifier($platform, $resultUrl) !== $expectedIdentifier) {
                    continue;
                }

                $status = is_string($result['status'] ?? null)
                    ? strtolower(trim($result['status']))
                    : 'status_not_returned';
                $status = preg_replace('/^url_retrieval_status_/', '', $status) ?? $status;

                return [
                    'used' => true,
                    'status' => preg_match('/^[a-z_]{1,40}$/', $status) === 1 ? $status : 'unknown',
                ];
            }
        }

        return ['used' => false, 'status' => 'not_invoked_or_profile_not_matched'];
    }
}
