<?php

namespace App\Services;

use Closure;

class PublicationExtractionService
{
    public function __construct(private FormAutofillService $formAutofill) {}

    /**
     * Extract structured bibliographic metadata from source text.
     *
     * @return array<string, mixed>
     */
    public function extractFromText(string $text, ?Closure $onModelStatus = null): array
    {
        return $this->formAutofill->extractFromText('publications', $text, $onModelStatus);
    }

    /**
     * Extract structured bibliographic metadata from an image or PDF file.
     *
     * @return array<string, mixed>
     */
    public function extractFromFile(string $path, ?Closure $onModelStatus = null): array
    {
        return $this->formAutofill->extractFromFile('publications', $path, $onModelStatus);
    }

    /**
     * Extract structured bibliographic metadata from an allowed web page.
     *
     * @return array<string, mixed>
     */
    public function extractFromUrl(string $url, ?Closure $onModelStatus = null): array
    {
        return $this->formAutofill->extractFromUrl('publications', $url, $onModelStatus);
    }
}
