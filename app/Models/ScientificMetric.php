<?php

namespace App\Models;

use Database\Factories\ScientificMetricFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScientificMetric extends Model
{
    public const PLATFORMS = [
        'scopus',
        'google_scholar',
        'web_of_science',
    ];

    public const REFRESH_NOT_CONFIGURED = 'not_configured';

    public const REFRESH_NOT_CHECKED = 'not_checked';

    public const REFRESH_QUEUED = 'queued';

    public const REFRESH_PROCESSING = 'processing';

    public const REFRESH_SUCCEEDED = 'succeeded';

    public const REFRESH_FAILED = 'failed';

    private const PROFILE_DOMAINS = [
        'scopus' => ['scopus.com'],
        'google_scholar' => ['scholar.google.com'],
        'web_of_science' => ['webofscience.com', 'researcherid.com'],
    ];

    /** @use HasFactory<ScientificMetricFactory> */
    use HasFactory;

    protected $fillable = [
        'platform',
        'profile_url',
        'verified_profile_identifier',
        'refresh_status',
        'last_attempted_at',
        'last_successful_at',
        'last_error',
        'documents_count',
        'citations_count',
        'h_index',
        'i10_index',
        'yearly_citations',
        'metrics_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'documents_count' => 'integer',
            'citations_count' => 'integer',
            'h_index' => 'integer',
            'i10_index' => 'integer',
            'yearly_citations' => 'array',
            'metrics_date' => 'date:Y-m-d',
            'is_active' => 'boolean',
            'last_attempted_at' => 'datetime',
            'last_successful_at' => 'datetime',
        ];
    }

    public static function profileUrlMatchesPlatform(string $platform, string $url): bool
    {
        return self::profileIdentifier($platform, $url) !== null;
    }

    /**
     * @return list<string>
     */
    public static function profileDomains(string $platform): array
    {
        return self::PROFILE_DOMAINS[$platform] ?? [];
    }

    public static function profileIdentifier(string $platform, string $url): ?string
    {
        try {
            $parts = parse_url($url);
        } catch (\ValueError) {
            return null;
        }

        if (! is_array($parts)
            || strtolower($parts['scheme'] ?? '') !== 'https'
            || ! isset($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || (isset($parts['port']) && $parts['port'] !== 443)) {
            return null;
        }

        $host = strtolower(rtrim($parts['host'], '.'));

        if (! self::hostMatchesPlatform($platform, $host)) {
            return null;
        }

        parse_str($parts['query'] ?? '', $query);
        $path = rtrim($parts['path'] ?? '', '/');

        $identifier = match ($platform) {
            'scopus' => $path === '/authid/detail.uri'
                ? self::matchingIdentifier($query['authorId'] ?? null, '/^\d{1,32}$/')
                : null,
            'google_scholar' => $path === '/citations'
                ? self::matchingIdentifier($query['user'] ?? null, '/^[A-Za-z0-9_-]{1,128}$/')
                : null,
            'web_of_science' => self::webOfScienceIdentifier($host, $path),
            default => null,
        };

        return $identifier === null ? null : $platform.':'.$identifier;
    }

    private static function hostMatchesPlatform(string $platform, string $host): bool
    {
        foreach (self::profileDomains($platform) as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private static function matchingIdentifier(mixed $value, string $pattern): ?string
    {
        return is_string($value) && preg_match($pattern, $value) === 1
            ? $value
            : null;
    }

    private static function webOfScienceIdentifier(string $host, string $path): ?string
    {
        if (str_ends_with($host, '.researcherid.com') || $host === 'researcherid.com') {
            return preg_match('#^/rid/([A-Za-z0-9-]{1,64})$#', $path, $matches) === 1
                ? $matches[1]
                : null;
        }

        return preg_match('#^/wos/author/record/([A-Za-z0-9-]{1,64})$#', $path, $matches) === 1
            ? $matches[1]
            : null;
    }
}
