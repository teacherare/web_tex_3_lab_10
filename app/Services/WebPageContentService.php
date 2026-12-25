<?php

namespace App\Services;

use Closure;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use LengthException;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

class WebPageContentService
{
    private const MAX_DOWNLOAD_BYTES = 2 * 1024 * 1024;

    private const MAX_CONTENT_CHARACTERS = 20_000;

    private const MAX_REDIRECTS = 3;

    private const BLOCKED_IP_RANGES = [
        '0.0.0.0/8',
        '10.0.0.0/8',
        '100.64.0.0/10',
        '127.0.0.0/8',
        '169.254.0.0/16',
        '172.16.0.0/12',
        '192.0.0.0/24',
        '192.0.2.0/24',
        '192.88.99.0/24',
        '192.168.0.0/16',
        '192.31.196.0/24',
        '192.52.193.0/24',
        '192.175.48.0/24',
        '198.18.0.0/15',
        '198.51.100.0/24',
        '203.0.113.0/24',
        '224.0.0.0/4',
        '240.0.0.0/4',
        '255.255.255.255/32',
        '::/96',
        '::1/128',
        '64:ff9b::/96',
        '64:ff9b:1::/48',
        '100::/64',
        '2001::/23',
        '2001:db8::/32',
        '2002::/16',
        '3fff::/20',
        '5f00::/16',
        'fc00::/7',
        'fe80::/10',
        'ff00::/8',
    ];

    private const META_LABELS = [
        'description' => 'Meta description',
        'og:title' => 'Open Graph title',
        'og:description' => 'Open Graph description',
        'og:type' => 'Open Graph type',
        'og:site_name' => 'Open Graph site',
        'citation_title' => 'Citation title',
        'citation_author' => 'Citation author',
        'citation_publication_date' => 'Citation publication date',
        'citation_online_date' => 'Citation online date',
        'citation_journal_title' => 'Citation journal',
        'citation_conference_title' => 'Citation conference',
        'citation_book_title' => 'Citation book',
        'citation_publisher' => 'Citation publisher',
        'citation_volume' => 'Citation volume',
        'citation_issue' => 'Citation issue',
        'citation_firstpage' => 'Citation first page',
        'citation_lastpage' => 'Citation last page',
        'citation_doi' => 'Citation DOI',
        'citation_isbn' => 'Citation ISBN',
        'citation_issn' => 'Citation ISSN',
        'citation_language' => 'Citation language',
        'citation_keywords' => 'Citation keywords',
        'dc.title' => 'Dublin Core title',
        'dc.creator' => 'Dublin Core creator',
        'dc.description' => 'Dublin Core description',
        'dc.date' => 'Dublin Core date',
        'dc.publisher' => 'Dublin Core publisher',
        'dc.identifier' => 'Dublin Core identifier',
    ];

    private const JSON_LD_PUBLICATION_TYPES = [
        'article',
        'scholarlyarticle',
        'newsarticle',
        'book',
        'chapter',
        'bookchapter',
        'report',
        'thesis',
        'conferencepaper',
        'creativework',
    ];

    private const JSON_LD_FIELDS = [
        'headline' => 'Structured title',
        'name' => 'Structured name',
        'description' => 'Structured description',
        'articleBody' => 'Structured article text',
        'author' => 'Structured author',
        'publisher' => 'Structured publisher',
        'isPartOf' => 'Structured source',
        'datePublished' => 'Structured publication date',
        'dateCreated' => 'Structured creation date',
        'inLanguage' => 'Structured language',
        'identifier' => 'Structured identifier',
        'pagination' => 'Structured pages',
        'pageStart' => 'Structured first page',
        'pageEnd' => 'Structured last page',
        'keywords' => 'Structured keywords',
    ];

    /**
     * @param  Closure(string): array<int, mixed>|null  $dnsResolver  Optional DNS resolver for deterministic tests.
     */
    public function __construct(private ?Closure $dnsResolver = null) {}

    /**
     * Fetch a public HTTPS page and return its useful, bounded content.
     *
     * @param  list<string>  $allowedDomains
     */
    public function getContent(string $url, array $allowedDomains = []): string
    {
        $page = $this->fetchPage($url, $allowedDomains);

        if (trim($page->content) === '') {
            throw new RuntimeException(
                'Web-sahifadan foydali nashr ma’lumoti topilmadi. Ma’lumotni matn yoki tasvir shaklida taqdim eting.',
            );
        }

        return $page->content;
    }

    /**
     * Fetch a public HTTPS page and retain its bounded HTML and response status.
     *
     * @param  list<string>  $allowedDomains
     */
    public function fetchPage(string $url, array $allowedDomains = []): ScientificMetricProfilePage
    {
        [$response, $currentUrl] = $this->download($url, $allowedDomains, 'text/html,application/xhtml+xml');
        $status = $response->status();

        $contentType = strtolower(trim(explode(';', $response->header('Content-Type', ''), 2)[0]));

        if (! in_array($contentType, ['text/html', 'application/xhtml+xml'], true)) {
            throw new WebPageFetchException(
                'Manba HTML web-sahifa emas. Ma’lumotni matn yoki tasvir shaklida taqdim eting.',
                $status,
                true,
            );
        }

        $html = $response->body();

        if (strlen($html) > self::MAX_DOWNLOAD_BYTES) {
            throw new RuntimeException('Web-sahifa hajmi 2 MB dan oshmasligi kerak.');
        }

        if (strtolower($response->header('cf-mitigated', '')) === 'challenge' || $this->isAccessChallenge($html)) {
            throw new WebPageFetchException(
                'Web-sahifada CAPTCHA yoki himoya tekshiruvi aniqlandi. Uni chetlab o‘tmaymiz; ma’lumotni matn yoki tasvir shaklida taqdim eting.',
                $status,
                false,
            );
        }

        return new ScientificMetricProfilePage(
            $status,
            $currentUrl,
            $html,
            $this->extractUsefulContent($html),
            $this->charsetFromContentType($response->header('Content-Type', '')),
        );
    }

    public function fetchImage(string $url): string
    {
        [$response] = $this->download($url, [], 'image/jpeg,image/png,image/webp');

        return $response->body();
    }

    public function isPublicUrl(string $url): bool
    {
        try {
            $this->validateUrlAndResolve($url);

            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    /**
     * @param  list<string>  $allowedDomains
     * @return array{Response, string}
     */
    private function download(string $url, array $allowedDomains, string $accept): array
    {
        $currentUrl = trim($url);
        $redirectCount = 0;

        while (true) {
            [$requestHost, $addresses] = $this->validateUrlAndResolve($currentUrl, $allowedDomains);
            $response = $this->requestPage($currentUrl, $requestHost, $addresses, $accept);

            if (! in_array($response->status(), [300, 301, 302, 303, 307, 308], true)) {
                break;
            }

            if ($redirectCount >= self::MAX_REDIRECTS) {
                throw new RuntimeException('Web-sahifa 3 tadan ortiq yo‘naltirishga urindi.');
            }

            $location = trim($response->header('Location', ''));

            if ($location === '') {
                throw new RuntimeException('Web-sahifaning yo‘naltirish manzili ko‘rsatilmagan.');
            }

            $currentUrl = $this->resolveRedirectUrl($currentUrl, $location);
            $redirectCount++;
        }

        $status = $response->status();

        if (in_array($status, [401, 403, 429], true)) {
            throw new WebPageFetchException(
                'Web-sahifaga kirish cheklangan yoki himoya tekshiruvi mavjud. Ma’lumotni matn yoki tasvir shaklida taqdim eting.',
                $status,
            );
        }

        if (in_array($status, [404, 410], true)) {
            throw new WebPageFetchException(
                'Web-sahifa topilmadi. Manzilni tekshiring yoki ma’lumotni matn yoki tasvir shaklida taqdim eting.',
                $status,
                true,
            );
        }

        if (! $response->successful()) {
            throw new WebPageFetchException(
                'Web-sahifa serveri muvaffaqiyatli javob bermadi. Ma’lumotni matn yoki tasvir shaklida taqdim eting.',
                $status,
                $status >= 500,
            );
        }

        return [$response, $currentUrl];
    }

    private function charsetFromContentType(string $contentType): ?string
    {
        if (preg_match('/;\s*charset\s*=\s*["\']?([a-z0-9._-]{1,40})/i', $contentType, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }

    /**
     * @param  list<string>  $addresses
     */
    private function requestPage(string $url, string $requestHost, array $addresses, string $accept): Response
    {
        if (! extension_loaded('curl') || ! defined('CURLOPT_RESOLVE')) {
            throw new RuntimeException('Xavfsiz web-so‘rov uchun cURL DNS tekshiruvi mavjud emas.');
        }

        $hostAddress = trim($requestHost, '[]');
        $resolveEntries = [];
        if (filter_var($hostAddress, FILTER_VALIDATE_IP) === false) {
            $resolvedAddresses = array_map(
                fn (string $address): string => str_contains($address, ':') ? '['.$address.']' : $address,
                $addresses,
            );
            $resolveEntries[] = $requestHost.':443:'.implode(',', $resolvedAddresses);
        }

        $downloadLimitExceeded = false;
        $request = Http::accept($accept)
            ->withHeaders(['Accept-Encoding' => 'identity'])
            ->connectTimeout(5)
            ->timeout(15)
            ->setHandler(new CurlHandler)
            ->withOptions([
                'allow_redirects' => false,
                'decode_content' => false,
                'protocols' => ['https'],
                'proxy' => '',
                'verify' => true,
                'curl' => [
                    constant('CURLOPT_RESOLVE') => $resolveEntries,
                ],
                'on_headers' => function (ResponseInterface $response) use (&$downloadLimitExceeded): void {
                    $contentLength = $response->getHeaderLine('Content-Length');

                    if ($contentLength !== '' && ctype_digit($contentLength)
                        && (int) $contentLength > self::MAX_DOWNLOAD_BYTES) {
                        $downloadLimitExceeded = true;

                        throw new LengthException;
                    }
                },
                'progress' => function (
                    int $downloadTotal,
                    int $downloaded,
                    int $uploadTotal,
                    int $uploaded,
                ) use (&$downloadLimitExceeded): void {
                    if ($downloadTotal > self::MAX_DOWNLOAD_BYTES || $downloaded > self::MAX_DOWNLOAD_BYTES) {
                        $downloadLimitExceeded = true;

                        throw new LengthException;
                    }
                },
            ]);

        try {
            $response = $request->get($url);
        } catch (LengthException) {
            throw new RuntimeException('Web-sahifa hajmi 2 MB dan oshmasligi kerak.');
        } catch (ConnectionException) {
            if ($downloadLimitExceeded) {
                throw new RuntimeException('Web-sahifa hajmi 2 MB dan oshmasligi kerak.');
            }

            throw new WebPageFetchException(
                'Web-sahifa serveri javob bermadi. Ma’lumotni matn yoki tasvir shaklida taqdim eting.',
                null,
                true,
            );
        }

        $contentLength = $response->header('Content-Length', '');

        if (ctype_digit($contentLength) && (int) $contentLength > self::MAX_DOWNLOAD_BYTES) {
            throw new RuntimeException('Web-sahifa hajmi 2 MB dan oshmasligi kerak.');
        }

        $contentEncoding = strtolower(trim($response->header('Content-Encoding', '')));

        if ($contentEncoding !== '' && $contentEncoding !== 'identity') {
            throw new RuntimeException('Siqilgan web-sahifa formati qo‘llab-quvvatlanmaydi.');
        }

        if (strlen($response->body()) > self::MAX_DOWNLOAD_BYTES) {
            throw new RuntimeException('Web-sahifa hajmi 2 MB dan oshmasligi kerak.');
        }

        return $response;
    }

    private function resolveRedirectUrl(string $baseUrl, string $location): string
    {
        try {
            return (string) UriResolver::resolve(new Uri($baseUrl), new Uri($location))
                ->withFragment('');
        } catch (\InvalidArgumentException|\ValueError) {
            throw new RuntimeException('Web-sahifaning yo‘naltirish manzili yaroqsiz.');
        }
    }

    /**
     * @return array{string, list<string>}
     */
    private function validateUrlAndResolve(string $url, array $allowedDomains = []): array
    {
        try {
            $parts = parse_url($url);
        } catch (\ValueError) {
            throw new RuntimeException('Faqat 443-portdagi HTTPS web-manzillar qabul qilinadi.');
        }

        if (preg_match('/[\x00-\x20\x7f\\\\]/', $url)
            || ! is_array($parts)
            || strtolower($parts['scheme'] ?? '') !== 'https'
            || ! isset($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || (isset($parts['port']) && $parts['port'] !== 443)) {
            throw new RuntimeException('Faqat 443-portdagi HTTPS web-manzillar qabul qilinadi.');
        }

        $requestHost = strtolower($parts['host']);
        $normalizedHost = rtrim(trim($requestHost, '[]'), '.');

        if ($normalizedHost === '') {
            throw new RuntimeException('HTTPS web-manzilida host ko‘rsatilmagan.');
        }

        if ($allowedDomains !== [] && ! $this->hostMatchesAllowedDomains($normalizedHost, $allowedDomains)) {
            throw new RuntimeException('Profil havolasi rasmiy platforma domenidan tashqariga yo‘naltirildi.');
        }

        if ($normalizedHost === 'localhost' || str_ends_with($normalizedHost, '.localhost')) {
            throw new RuntimeException('Localhost manzillariga web-so‘rov yuborish taqiqlangan.');
        }

        if (filter_var($normalizedHost, FILTER_VALIDATE_IP) !== false) {
            if (! $this->isPublicAddress($normalizedHost)) {
                throw new RuntimeException('Web-sahifa maxsus yoki ichki IP manzilga yo‘naltirilgan.');
            }

            return [$requestHost, [$normalizedHost]];
        }

        if (preg_match('/^(?:(?:0x[0-9a-f]+|[0-9]+)\.)*(?:0x[0-9a-f]+|[0-9]+)$/i', $normalizedHost) === 1
            || strlen($normalizedHost) > 253
            || filter_var($normalizedHost, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
            throw new RuntimeException('HTTPS web-manzilidagi domen nomi yaroqsiz.');
        }

        $addresses = $this->dnsResolver !== null
            ? ($this->dnsResolver)($normalizedHost)
            : $this->resolveDnsAddresses($normalizedHost);

        if (! is_array($addresses) || $addresses === []) {
            throw new RuntimeException('Web-sahifa domeni DNS orqali topilmadi.');
        }

        foreach ($addresses as $address) {
            if (! is_string($address) || ! $this->isPublicAddress($address)) {
                throw new RuntimeException('Web-sahifa domeni maxsus yoki ichki IP manzilga yo‘naltirilgan.');
            }
        }

        $addresses = array_values(array_unique($addresses));

        return [$requestHost, $addresses];
    }

    /**
     * @param  list<string>  $allowedDomains
     */
    private function hostMatchesAllowedDomains(string $host, array $allowedDomains): bool
    {
        foreach ($allowedDomains as $domain) {
            $domain = strtolower(rtrim($domain, '.'));

            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function resolveDnsAddresses(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);

        if (! is_array($records)) {
            return [];
        }

        $addresses = [];

        foreach ($records as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? null;

            if (is_string($address)) {
                $addresses[] = $address;
            }
        }

        return $addresses;
    }

    private function isPublicAddress(string $address): bool
    {
        if (filter_var(
            $address,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        ) === false) {
            return false;
        }

        $packedAddress = inet_pton($address);

        if ($packedAddress === false) {
            return false;
        }

        if (strlen($packedAddress) === 16 && ! $this->isInCidr($address, '2000::/3')) {
            return false;
        }

        foreach (self::BLOCKED_IP_RANGES as $range) {
            if ($this->isInCidr($address, $range)) {
                return false;
            }
        }

        return true;
    }

    private function isInCidr(string $address, string $cidr): bool
    {
        [$network, $prefixLength] = explode('/', $cidr, 2);
        $packedAddress = inet_pton($address);
        $packedNetwork = inet_pton($network);

        if ($packedAddress === false || $packedNetwork === false
            || strlen($packedAddress) !== strlen($packedNetwork)) {
            return false;
        }

        $prefixLength = (int) $prefixLength;
        $wholeBytes = intdiv($prefixLength, 8);

        if (substr($packedAddress, 0, $wholeBytes) !== substr($packedNetwork, 0, $wholeBytes)) {
            return false;
        }

        $remainingBits = $prefixLength % 8;

        if ($remainingBits === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $remainingBits)) & 0xFF;

        return (ord($packedAddress[$wholeBytes]) & $mask) === (ord($packedNetwork[$wholeBytes]) & $mask);
    }

    private function htmlDocument(string $html): DOMDocument
    {
        $document = new DOMDocument('1.0', 'UTF-8');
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

        if (! $loaded) {
            throw new RuntimeException('Web-sahifa HTML tarkibini o‘qib bo‘lmadi.');
        }

        return $document;
    }

    private function extractUsefulContent(string $html): string
    {
        $xpath = new DOMXPath($this->htmlDocument($html));
        $sections = [];
        $title = $this->firstNodeText($xpath, '//title');
        $heading = $this->firstNodeText($xpath, '//h1');
        $citationTitle = null;
        $openGraphTitle = null;

        $this->appendSection($sections, 'Page title', $title);
        $this->appendSection($sections, 'Main heading', $heading);

        $metaNodes = $xpath->query('//meta[@name or @property]');

        if ($metaNodes !== false) {
            foreach ($metaNodes as $metaNode) {
                $name = strtolower(trim($metaNode->getAttribute('name')));

                if ($name === '') {
                    $name = strtolower(trim($metaNode->getAttribute('property')));
                }

                if ($name === 'citation_title') {
                    $citationTitle = $metaNode->getAttribute('content');
                } elseif ($name === 'og:title') {
                    $openGraphTitle = $metaNode->getAttribute('content');
                }

                if (isset(self::META_LABELS[$name])) {
                    $this->appendSection(
                        $sections,
                        self::META_LABELS[$name],
                        $metaNode->getAttribute('content'),
                    );
                }
            }
        }

        $jsonLdRecords = [];
        $scripts = $xpath->query('//script');

        if ($scripts !== false) {
            foreach ($scripts as $script) {
                if ($script instanceof DOMElement
                    && str_contains(strtolower($script->getAttribute('type')), 'application/ld+json')) {
                    $decoded = json_decode($script->textContent, true);

                    $this->collectJsonLdRecords($decoded, $jsonLdRecords);
                }
            }
        }

        $preferredTitle = $citationTitle ?: $openGraphTitle ?: $heading ?: $title;
        $jsonLdRecord = $this->selectJsonLdRecord($jsonLdRecords, $preferredTitle);

        if ($jsonLdRecord !== null) {
            foreach (self::JSON_LD_FIELDS as $field => $label) {
                if (array_key_exists($field, $jsonLdRecord)) {
                    $this->appendSection(
                        $sections,
                        $label,
                        $this->jsonLdValue($jsonLdRecord[$field]),
                    );
                }
            }
        }

        $this->removeUnhelpfulNodes($xpath);
        $contentNode = $this->bestContentNode($xpath);

        if ($contentNode !== null) {
            $this->appendSection($sections, 'Publication page content', $this->contentNodeText($xpath, $contentNode));
        }

        $content = implode("\n", array_values(array_unique($sections)));

        return mb_substr($content, 0, self::MAX_CONTENT_CHARACTERS, 'UTF-8');
    }

    private function firstNodeText(DOMXPath $xpath, string $query): ?string
    {
        $nodes = $xpath->query($query);

        return $nodes !== false && $nodes->length > 0
            ? $this->nodeText($xpath, $nodes->item(0))
            : null;
    }

    private function appendSection(array &$sections, string $label, ?string $value): void
    {
        if ($value === null) {
            return;
        }

        $value = $this->normalizeText($value);

        if ($value !== '') {
            $sections[] = $label.': '.$value;
        }
    }

    /**
     * @param  array<string, mixed>|list<mixed>|null  $value
     * @param  list<array<string, mixed>>  $records
     */
    private function collectJsonLdRecords(mixed $value, array &$records): void
    {
        if (! is_array($value)) {
            return;
        }

        if (array_is_list($value)) {
            foreach ($value as $item) {
                $this->collectJsonLdRecords($item, $records);
            }

            return;
        }

        $types = $value['@type'] ?? [];
        $types = is_array($types) ? $types : [$types];
        $types = array_map(
            static fn (mixed $type): string => is_string($type)
                ? strtolower(substr($type, (strrpos($type, '/') ?: -1) + 1))
                : '',
            $types,
        );

        if (array_intersect($types, self::JSON_LD_PUBLICATION_TYPES) !== []) {
            $records[] = $value;
        }

        foreach (['@graph', 'mainEntity'] as $key) {
            if (isset($value[$key])) {
                $this->collectJsonLdRecords($value[$key], $records);
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return array<string, mixed>|null
     */
    private function selectJsonLdRecord(array $records, ?string $preferredTitle): ?array
    {
        if ($records === []) {
            return null;
        }

        $preferredTitle = $this->normalizeComparisonText($preferredTitle ?? '');

        foreach ($records as $record) {
            $title = $this->jsonLdValue($record['headline'] ?? $record['name'] ?? null);

            if ($preferredTitle !== ''
                && $this->normalizeComparisonText($title ?? '') === $preferredTitle) {
                return $record;
            }
        }

        return $records[0];
    }

    private function jsonLdValue(mixed $value): ?string
    {
        if (is_string($value) || is_numeric($value)) {
            return (string) $value;
        }

        if (! is_array($value)) {
            return null;
        }

        if (array_is_list($value)) {
            $values = array_filter(array_map($this->jsonLdValue(...), $value));

            return $values !== [] ? implode(', ', $values) : null;
        }

        foreach (['name', 'headline', 'value', '@value'] as $key) {
            if (isset($value[$key])) {
                return $this->jsonLdValue($value[$key]);
            }
        }

        return null;
    }

    private function removeUnhelpfulNodes(DOMXPath $xpath): void
    {
        $nodes = $xpath->query('//script | //style | //nav | //footer | //aside | //form | //button | //noscript | //iframe | //svg | //canvas | //*[@hidden or @aria-hidden="true"]');

        if ($nodes !== false) {
            foreach ($nodes as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        $decorativeNodes = $xpath->query('//*[@id or @class]');

        if ($decorativeNodes !== false) {
            foreach ($decorativeNodes as $node) {
                $attributes = strtolower($node->getAttribute('id').' '.$node->getAttribute('class'));

                if (preg_match('/(?:^|[\s_-])(?:ad|ads|ad-container|advert(?:isement|ising)?|sponsor(?:ed)?|cookie(?:-banner)?|social-share|newsletter|sidebar|related-(?:posts|articles)|recommendations?)(?:$|[\s_-])/i', $attributes) === 1) {
                    $node->parentNode?->removeChild($node);
                }
            }
        }
    }

    private function bestContentNode(DOMXPath $xpath): ?DOMNode
    {
        $nodes = $xpath->query('//article | //main');

        if ($nodes === false || $nodes->length === 0) {
            $nodes = $xpath->query('//body');
        }

        if ($nodes === false) {
            return null;
        }

        $bestNode = null;
        $bestLength = 0;

        foreach ($nodes as $node) {
            $text = $this->nodeText($xpath, $node);
            $length = mb_strlen($text, 'UTF-8');

            if ($length > $bestLength) {
                $bestNode = $node;
                $bestLength = $length;
            }
        }

        return $bestNode;
    }

    private function nodeText(DOMXPath $xpath, ?DOMNode $node): ?string
    {
        if ($node === null) {
            return null;
        }

        $textNodes = $xpath->query('.//text()[normalize-space()]', $node);

        if ($textNodes === false) {
            return null;
        }

        $parts = [];

        foreach ($textNodes as $textNode) {
            $text = $this->normalizeText($textNode->textContent);

            if ($text !== '') {
                $parts[] = $text;
            }
        }

        return $parts !== [] ? implode(' ', $parts) : null;
    }

    private function contentNodeText(DOMXPath $xpath, DOMNode $node): ?string
    {
        $blocks = $xpath->query('.//*[self::p or self::li or self::h2 or self::h3 or self::h4 or self::h5 or self::h6 or self::blockquote or self::td or self::th]', $node);

        if ($blocks === false || $blocks->length === 0) {
            return $this->nodeText($xpath, $node);
        }

        $parts = [];
        $seen = [];

        foreach ($blocks as $block) {
            $nestedBlocks = $xpath->query('.//*[self::p or self::li or self::h2 or self::h3 or self::h4 or self::h5 or self::h6 or self::blockquote or self::td or self::th]', $block);

            if ($nestedBlocks !== false && $nestedBlocks->length > 0) {
                continue;
            }

            $text = $this->normalizeText($block->textContent);

            if ($text !== '' && ! isset($seen[$text])) {
                $seen[$text] = true;
                $parts[] = $text;
            }
        }

        return $parts !== [] ? implode(' ', $parts) : $this->nodeText($xpath, $node);
    }

    private function normalizeText(string $text): string
    {
        $normalized = preg_replace('/[\p{Z}\s]+/u', ' ', trim($text));

        return is_string($normalized) ? trim($normalized) : trim($text);
    }

    private function normalizeComparisonText(string $text): string
    {
        return mb_strtolower($this->normalizeText($text), 'UTF-8');
    }

    private function isAccessChallenge(string $html): bool
    {
        $lowerHtml = strtolower($html);

        foreach (['cf-chl-', 'challenge-platform', 'h-captcha', 'captcha-form', 'verify you are human'] as $marker) {
            if (str_contains($lowerHtml, $marker)) {
                return true;
            }
        }

        if (! str_contains($lowerHtml, 'g-recaptcha')) {
            return false;
        }

        $document = $this->htmlDocument($html);
        $xpath = new DOMXPath($document);
        $reviewForms = $xpath->query('//form[@id="review-form" and .//*[contains(concat(" ", normalize-space(@class), " "), " g-recaptcha ")]]');

        if ($reviewForms->length !== 1) {
            return true;
        }

        // A public product can require CAPTCHA only for submitting a review.
        foreach ($xpath->query('//form[@id="review-form"] | //script') as $node) {
            $node->parentNode?->removeChild($node);
        }

        return ! $xpath->evaluate('boolean(//main//h1[normalize-space()] and //meta[@property="og:title" and @content] and //main//*[contains(@class,"product__description") and normalize-space()])')
            || stripos($document->saveHTML(), 'g-recaptcha') !== false;
    }
}
