<?php

namespace App\Services;

use App\Models\ScientificMetric;
use RuntimeException;

class PublicScientificMetricProfileSource implements DetailedScientificMetricProfileSource
{
    public function __construct(private WebPageContentService $webPageContent) {}

    public function retrieve(ScientificMetric $metric): string
    {
        $page = $this->retrievePage($metric);

        if (trim($page->content) === '') {
            throw new RuntimeException(
                'Web-sahifadan foydali nashr ma’lumoti topilmadi. Ma’lumotni matn yoki tasvir shaklida taqdim eting.',
            );
        }

        return $page->content;
    }

    public function retrievePage(ScientificMetric $metric): ScientificMetricProfilePage
    {
        $url = $metric->profile_url;

        if (! is_string($url) || ! ScientificMetric::profileUrlMatchesPlatform($metric->platform, $url)) {
            throw new RuntimeException('Profil havolasi platforma domeni yoki identifikatoriga mos emas.');
        }

        try {
            $page = $this->webPageContent->fetchPage(
                $url,
                ScientificMetric::profileDomains($metric->platform),
            );

            $expectedIdentifier = ScientificMetric::profileIdentifier($metric->platform, $url);

            if (! is_string($expectedIdentifier)
                || ScientificMetric::profileIdentifier($metric->platform, $page->finalUrl) !== $expectedIdentifier) {
                throw new WebPageFetchException(
                    __('The profile page redirected to a different profile.'),
                    $page->httpStatus,
                );
            }

            return $page;
        } catch (WebPageFetchException $exception) {
            throw new WebPageFetchException(
                $this->localizedError($exception->getMessage()),
                $exception->httpStatus,
                $exception->allowsUrlContextFallback,
                $exception,
            );
        } catch (RuntimeException $exception) {
            throw new RuntimeException($this->localizedError($exception->getMessage()), $exception->getCode(), $exception);
        }
    }

    private function localizedError(string $message): string
    {
        $message = str_replace(
            ' Ma’lumotni matn yoki tasvir shaklida taqdim eting.',
            '',
            $message,
        );

        return match (true) {
            str_contains($message, 'kirish cheklangan') => __('The profile page is access-restricted or protected; access checks were not bypassed.'),
            str_contains($message, 'CAPTCHA') => __('The profile page presents an anti-bot challenge; it was not bypassed.'),
            str_contains($message, 'topilmadi') => __('The profile page could not be found.'),
            str_contains($message, 'rasmiy platforma domenidan tashqariga') => __('The profile URL redirected outside the official platform domain.'),
            str_contains($message, 'serveri muvaffaqiyatli javob bermadi') => __('The profile page server did not return a successful response.'),
            default => $message,
        };
    }
}
