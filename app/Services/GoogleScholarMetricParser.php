<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;

class GoogleScholarMetricParser
{
    /**
     * @return array{documents_count: int|null, citations_count: int|null, h_index: int|null, i10_index: int|null, yearly_citations: null}
     */
    public function extract(string $html, ?string $charset = null): array
    {
        $metrics = [
            'documents_count' => null,
            'citations_count' => null,
            'h_index' => null,
            'i10_index' => null,
            'yearly_citations' => null,
        ];
        $xpath = $this->xpath($html, $charset);

        if ($xpath === null) {
            return $metrics;
        }

        $tables = $xpath->query('//table[@id="gsc_rsb_st"]');
        $table = $tables !== false ? $tables->item(0) : null;

        if (! $table instanceof DOMElement) {
            return $metrics;
        }

        $rows = $xpath->query('.//tr', $table);

        if ($rows === false || $rows->length < 2) {
            return $metrics;
        }

        $allColumn = $this->allColumnIndex($xpath, $rows->item(0));

        if ($allColumn === null) {
            return $metrics;
        }

        foreach ($rows as $rowIndex => $row) {
            if ($rowIndex === 0 || ! $row instanceof DOMElement) {
                continue;
            }

            $cells = $xpath->query('./th|./td', $row);

            if ($cells === false || $cells->length <= $allColumn) {
                continue;
            }

            $label = $this->normalize((string) $cells->item(0)?->textContent);
            $value = $this->integerValue((string) $cells->item($allColumn)?->textContent);

            if ($value === null) {
                continue;
            }

            if ($this->labelMatches($label, [
                'citations',
                'citation',
                'цитирования',
                'цитирование',
                'цитат',
                'статистика цитирования',
            ])) {
                $metrics['citations_count'] = $value;
            } elseif ($this->labelMatches($label, ['h index', 'индекс h', 'h индекс'])) {
                $metrics['h_index'] = $value;
            } elseif ($this->labelMatches($label, ['i10 index', 'индекс i10', 'i10 индекс'])) {
                $metrics['i10_index'] = $value;
            }
        }

        return $metrics;
    }

    public function confirmsProfile(
        string $html,
        string $expectedProfileIdentifier,
        ?string $charset = null,
    ): bool {
        $expectedUserId = str_starts_with($expectedProfileIdentifier, 'google_scholar:')
            ? substr($expectedProfileIdentifier, strlen('google_scholar:'))
            : null;

        if ($expectedUserId === null || $expectedUserId === '') {
            return false;
        }

        $xpath = $this->xpath($html, $charset);

        if ($xpath === null) {
            return false;
        }

        $links = $xpath->query('//a[@href]');

        if ($links === false) {
            return false;
        }

        foreach ($links as $link) {
            if (! $link instanceof DOMElement) {
                continue;
            }

            try {
                $parts = parse_url(html_entity_decode($link->getAttribute('href'), ENT_QUOTES | ENT_HTML5));
            } catch (\ValueError) {
                continue;
            }

            if (! is_array($parts)) {
                continue;
            }

            parse_str($parts['query'] ?? '', $query);

            if (($query['user'] ?? null) === $expectedUserId) {
                return true;
            }
        }

        return false;
    }

    private function xpath(string $html, ?string $charset): ?DOMXPath
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $encoding = strtoupper($charset ?? 'UTF-8');

        if (! in_array($encoding, ['UTF-8', 'WINDOWS-1251', 'ISO-8859-1', 'WINDOWS-1252'], true)) {
            $encoding = 'UTF-8';
        }

        if ($encoding !== 'UTF-8') {
            $html = mb_convert_encoding($html, 'UTF-8', $encoding);
        }

        $html = preg_replace(
            '~<meta\b(?=[^>]*(?:charset\s*=|http-equiv\s*=\s*["\']?content-type))[^>]*>~i',
            '',
            $html,
        ) ?? $html;
        $document->encoding = 'UTF-8';
        $previousErrors = libxml_use_internal_errors(true);

        try {
            $loaded = $document->loadHTML(
                '<?xml encoding="UTF-8">'.$html,
                LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING,
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }

        return $loaded ? new DOMXPath($document) : null;
    }

    private function allColumnIndex(DOMXPath $xpath, ?\DOMNode $headerRow): ?int
    {
        if ($headerRow === null) {
            return null;
        }

        $headers = $xpath->query('./th|./td', $headerRow);

        if ($headers === false) {
            return null;
        }

        foreach ($headers as $index => $header) {
            if (in_array($this->normalize((string) $header->textContent), ['all', 'всего', 'все'], true)) {
                return $index;
            }
        }

        return null;
    }

    private function integerValue(string $value): ?int
    {
        $value = preg_replace('/[\s,.\x{00A0}\x{202F}]+/u', '', trim($value));

        return is_string($value) && ctype_digit($value)
            ? (int) $value
            : null;
    }

    private function normalize(string $value): string
    {
        $normalized = preg_replace('/[^\pL\pN]+/u', ' ', mb_strtolower($value, 'UTF-8'));

        return is_string($normalized) ? trim($normalized) : trim(mb_strtolower($value, 'UTF-8'));
    }

    /**
     * @param  list<string>  $labels
     */
    private function labelMatches(string $label, array $labels): bool
    {
        foreach ($labels as $candidate) {
            if ($label === $this->normalize($candidate)) {
                return true;
            }
        }

        return false;
    }
}
