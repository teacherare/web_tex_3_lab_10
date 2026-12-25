<?php

namespace App\Services;

use App\Ai\Agents\OnlineBookExtractor;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Responses\StructuredAgentResponse;
use RuntimeException;

class OnlineBookExtractionService
{
    public function __construct(
        private WebPageContentService $web,
        private OnlineBookPageParser $parser,
        private GeminiModelFailover $failover,
        private OnlineBookCoverService $covers,
    ) {}

    /**
     * @return array{title: ?string, authors: ?string, store_name: ?string, description: ?string, cover_preview: ?string, ai_unavailable: bool}
     */
    public function extract(string $url): array
    {
        $source = $this->parser->parse($this->web->fetchPage($url));
        $coverUrl = $source['cover_url'];
        unset($source['cover_url']);

        if (! $source['title'] && ! $source['description']) {
            throw new RuntimeException('No book metadata.');
        }

        $primary = config('services.gemini.model');
        $fallback = config('services.gemini.fallback_model');
        $ai = null;
        if (is_string($primary) && filled($primary) && is_string($fallback) && filled($fallback)) {
            $prompt = json_encode($source, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            try {
                $result = $this->failover->run(
                    $primary,
                    $fallback,
                    fn (string $model, int $timeout) => (new OnlineBookExtractor)->prompt(
                        $prompt, provider: Lab::Gemini, model: $model, timeout: $timeout,
                    ),
                    timeoutSeconds: 30,
                );
                if ($result instanceof StructuredAgentResponse) {
                    $ai = $result->toArray();
                }
            } catch (RuntimeException) {
                $ai = null;
            }
        }

        $description = $this->plainText($ai['description'] ?? null, 5000);
        $words = $description ? preg_match_all("/[\p{L}\p{N}]+(?:['’‘ʻ-][\p{L}\p{N}]+)*/u", $description) : 0;
        if (! $source['description'] || $words < 40 || $words > 60
            || preg_match('/\b(?:discounts?|reviews?|ratings?|prices?|chegirma|narx|sharhlar|uzs|usd)\b|[$€£%]|so[‘’ʻ\x27]m/iu', $description)) {
            $description = null;
        }

        $authors = $this->plainText($source['authors'], 2000);
        $candidate = $this->plainText($ai['authors'] ?? null, 2000);
        if (! $authors && $candidate && str_starts_with($source['title'] ?? '', $candidate.': ')) {
            $authors = $candidate;
        }

        $store = $this->plainText($source['store_name'], 255);
        $candidate = $this->plainText($ai['store_name'] ?? null, 255);
        if ($candidate && ! $store && str_ends_with($source['title'] ?? '', ' | '.$candidate)) {
            $store = $candidate;
        }

        $title = $this->plainText($source['title'], 500);
        $candidate = $this->plainText($ai['title'] ?? null, 500);
        if ($candidate && (($authors && $title === $authors.': '.$candidate)
            || ($store && $title === $candidate.' | '.$store))) {
            $title = $candidate;
        }

        return [
            'title' => $title,
            'authors' => $authors,
            'store_name' => $store,
            'description' => $description,
            'cover_preview' => $coverUrl ? $this->covers->preview($coverUrl) : null,
            'ai_unavailable' => $ai === null,
        ];
    }

    private function plainText(mixed $value, int $limit): ?string
    {
        if (! is_string($value) || mb_strlen($value) > $limit || preg_match('~[<>]|https?://~i', $value)) {
            return null;
        }

        return trim($value) !== '' ? trim($value) : null;
    }
}
