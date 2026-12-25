<?php

namespace App\Services;

use Closure;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;
use RuntimeException;
use Throwable;

class GeminiModelFailover
{
    private const TIMEOUT_SECONDS = 45;

    /**
     * Run a Gemini request against the primary model and, when appropriate, once against the fallback.
     *
     * @template TResult
     *
     * @param  Closure(string, int): TResult  $request
     * @param  Closure(string, string): void|null  $onModelStatus
     * @return TResult
     */
    public function run(
        string $primaryModel,
        string $fallbackModel,
        Closure $request,
        ?Closure $onModelStatus = null,
        int $timeoutSeconds = self::TIMEOUT_SECONDS,
    ): mixed {
        $models = [$primaryModel];

        if ($fallbackModel !== $primaryModel) {
            $models[] = $fallbackModel;
        }

        foreach ($models as $index => $model) {
            $onModelStatus?->__invoke($index === 0 ? 'attempting' : 'fallback', $model);

            try {
                $response = $request($model, $timeoutSeconds);
            } catch (ProviderOverloadedException|RateLimitedException) {
                if ($index < count($models) - 1) {
                    continue;
                }

                throw new RuntimeException(
                    __('The AI service is temporarily unavailable. Please try again later.'),
                    503,
                );
            } catch (Throwable) {
                throw new RuntimeException(
                    __('The Gemini request could not be completed. Check the API key and model settings.'),
                );
            }

            $onModelStatus?->__invoke('succeeded', $model);

            return $response;
        }

        throw new RuntimeException(
            __('The AI service is temporarily unavailable. Please try again later.'),
            503,
        );
    }
}
