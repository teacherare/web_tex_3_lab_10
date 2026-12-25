<?php

namespace Tests\Feature\Services;

use App\Ai\Agents\PublicationExtractor;
use App\Services\PublicationExtractionService;
use App\Services\WebPageContentService;
use App\Services\WebPageFetchException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Prompts\AgentPrompt;
use Tests\TestCase;

class WebPageContentServiceTest extends TestCase
{
    private const URL = 'https://asaxiy.uz/article/example';

    private const MODEL = 'gemini-primary-test';

    private const FALLBACK_MODEL = 'gemini-fallback-test';

    public function test_extracts_publication_metadata_and_deduplicated_article_text(): void
    {
        $html = <<<'HTML'
            <!doctype html>
            <html>
                <head>
                    <title>Web page title</title>
                    <meta name="description" content="Page description">
                    <meta property="og:title" content="Open Graph title">
                    <meta name="citation_title" content="Citation title">
                    <script type="application/ld+json">
                        {"@type":"ScholarlyArticle","headline":"Citation title","author":{"name":"Author Name"},"articleBody":"Structured article text","references":["Reference title"]}
                    </script>
                </head>
                <body>
                    <nav><p>Navigation discard</p></nav>
                    <main>
                        <article>
                            <h1>Publication heading</h1>
                            <p>Repeated source paragraph.</p>
                            <p>Repeated source paragraph.</p>
                            <p>Article body text.</p>
                            <div class="advertisement"><p>Advertisement discard</p></div>
                        </article>
                    </main>
                    <footer><p>Footer discard</p></footer>
                </body>
            </html>
            HTML;

        $this->fakePage($html);

        $content = app(WebPageContentService::class)->getContent(self::URL);

        $this->assertStringContainsString('Page title: Web page title', $content);
        $this->assertStringContainsString('Main heading: Publication heading', $content);
        $this->assertStringContainsString('Meta description: Page description', $content);
        $this->assertStringContainsString('Open Graph title: Open Graph title', $content);
        $this->assertStringContainsString('Citation title: Citation title', $content);
        $this->assertStringContainsString('Structured title: Citation title', $content);
        $this->assertStringContainsString('Structured author: Author Name', $content);
        $this->assertStringContainsString('Structured article text: Structured article text', $content);
        $this->assertSame(1, substr_count($content, 'Repeated source paragraph.'));
        $this->assertStringNotContainsString('Navigation discard', $content);
        $this->assertStringNotContainsString('Advertisement discard', $content);
        $this->assertStringNotContainsString('Footer discard', $content);
        $this->assertStringNotContainsString('Reference title', $content);
        Http::assertSent(fn (Request $request): bool => $request->url() === self::URL);
    }

    public function test_limits_extracted_content_to_twenty_thousand_characters(): void
    {
        $html = '<main><article><p>'.str_repeat('A', 25_000).'</p></article></main>';
        $this->fakePage($html);

        $content = app(WebPageContentService::class)->getContent(self::URL);

        $this->assertLessThanOrEqual(20_000, mb_strlen($content, 'UTF-8'));
    }

    public function test_fetches_any_public_https_domain_and_pins_each_resolved_address(): void
    {
        $resolverCalls = [];
        $requestOptions = null;
        $addresses = ['8.8.8.8', '2001:4860:4860::8888'];
        $this->bindDnsResolver(function (string $host) use (&$resolverCalls, $addresses): array {
            $resolverCalls[] = $host;

            return $addresses;
        });
        Http::preventStrayRequests();
        Http::fake([
            'https://journals.example/article' => function (Request $request, array $options) use (&$requestOptions) {
                $requestOptions = $options;

                return Http::response(
                    '<main><article><p>Public journal content.</p></article></main>',
                    200,
                    ['Content-Type' => 'text/html'],
                );
            },
        ]);

        $content = app(WebPageContentService::class)->getContent('https://journals.example/article');

        $this->assertStringContainsString('Public journal content.', $content);
        $this->assertSame(['journals.example'], $resolverCalls);
        $this->assertSame([
            'journals.example:443:8.8.8.8,[2001:4860:4860::8888]',
        ], $requestOptions['curl'][CURLOPT_RESOLVE]);
        $this->assertSame(['https'], $requestOptions['protocols']);
        $this->assertFalse($requestOptions['allow_redirects']);
        $this->assertSame('', $requestOptions['proxy']);
        $this->assertTrue($requestOptions['verify']);
        $this->assertSame(5, $requestOptions['connect_timeout']);
        $this->assertSame(15, $requestOptions['timeout']);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://journals.example/article');
    }

    public function test_accepts_a_public_ip_literal_without_performing_dns_resolution(): void
    {
        $resolverCalls = 0;
        $requestOptions = null;
        $this->bindDnsResolver(function () use (&$resolverCalls): array {
            $resolverCalls++;

            return [];
        });
        Http::preventStrayRequests();
        Http::fake([
            'https://8.8.8.8/article' => function (Request $request, array $options) use (&$requestOptions) {
                $requestOptions = $options;

                return Http::response(
                    '<main><article><p>Public IP page.</p></article></main>',
                    200,
                    ['Content-Type' => 'text/html'],
                );
            },
        ]);

        $content = app(WebPageContentService::class)->getContent('https://8.8.8.8/article');

        $this->assertStringContainsString('Public IP page.', $content);
        $this->assertSame(0, $resolverCalls);
        $this->assertSame([], $requestOptions['curl'][CURLOPT_RESOLVE]);
    }

    public function test_rejects_non_https_invalid_port_and_malformed_urls_before_dns_or_http(): void
    {
        Http::preventStrayRequests();
        $resolverCalls = 0;
        $this->bindDnsResolver(function (string $host) use (&$resolverCalls): array {
            $resolverCalls++;

            return ['8.8.8.8'];
        });

        foreach ([
            'http://asaxiy.uz/article',
            'https://user:password@asaxiy.uz/article',
            'https://asaxiy.uz:444/article',
            'https://asaxiy.uz:invalid/article',
            'https://foo..example/article',
            'https://0x7f000001/article',
            'https://localhost/article',
            'https://service.localhost/article',
            'not a URL',
        ] as $url) {
            $wasRejected = false;

            try {
                app(WebPageContentService::class)->getContent($url);
            } catch (\RuntimeException) {
                $wasRejected = true;
            }

            $this->assertTrue($wasRejected, 'Unsupported URL was accepted: '.$url);
        }

        $this->assertSame(0, $resolverCalls);
        Http::assertNothingSent();
    }

    public function test_rejects_private_and_reserved_ip_literals_before_http_requests(): void
    {
        Http::preventStrayRequests();
        $this->bindDnsResolver(fn (string $host): array => ['8.8.8.8']);

        foreach ([
            'https://127.0.0.1/article',
            'https://[::1]/article',
            'https://[2001:db8::1]/article',
            'https://[::ffff:127.0.0.1]/article',
        ] as $url) {
            try {
                app(WebPageContentService::class)->getContent($url);
                $this->fail('A private or reserved IP literal should be rejected: '.$url);
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('maxsus yoki ichki IP', $exception->getMessage());
            }
        }

        Http::assertNothingSent();
    }

    public function test_rejects_private_or_reserved_dns_addresses_without_http_requests(): void
    {
        Http::preventStrayRequests();
        foreach ([
            '127.0.0.1',
            '0.1.2.3',
            '10.0.0.1',
            '100.64.0.1',
            '169.254.1.1',
            '172.16.0.1',
            '192.0.0.9',
            '192.0.2.1',
            '192.31.196.1',
            '192.52.193.1',
            '192.88.99.1',
            '192.175.48.1',
            '192.168.1.1',
            '198.18.0.1',
            '198.51.100.1',
            '203.0.113.1',
            '224.0.0.1',
            '240.0.0.1',
            '255.255.255.255',
            '::',
            '::1',
            '::ffff:127.0.0.1',
            '64:ff9b::a00:1',
            '64:ff9b:1::1',
            '100::1',
            '2001::1',
            '2001:db8::1',
            '2002::1',
            '3fff::1',
            '5f00::1',
            '4000::1',
            'fc00::1',
            'fe80::1',
            'ff02::1',
        ] as $address) {
            $this->bindDnsResolver(fn (string $host): array => ['8.8.8.8', $address]);

            try {
                app(WebPageContentService::class)->getContent(self::URL);
                $this->fail('A domain resolving to a non-public address should be rejected: '.$address);
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('maxsus yoki ichki IP', $exception->getMessage());
            }
        }

        Http::assertNothingSent();
    }

    public function test_rejects_invalid_dns_resolver_entries_without_type_errors_or_http_requests(): void
    {
        Http::preventStrayRequests();
        $this->bindDnsResolver(fn (string $host): array => ['8.8.8.8', ['127.0.0.1']]);

        try {
            app(WebPageContentService::class)->getContent(self::URL);
            $this->fail('Non-string DNS results should be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('maxsus yoki ichki IP', $exception->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_accepts_public_ipv6_dns_answers(): void
    {
        $this->fakePage('<main><article><p>Publication details.</p></article></main>', [
            '2001:4860:4860::8888',
        ]);

        $content = app(WebPageContentService::class)->getContent(self::URL);

        $this->assertStringContainsString('Publication details.', $content);
        Http::assertSent(fn (Request $request): bool => $request->url() === self::URL);
    }

    public function test_follows_three_redirects_and_resolves_each_destination_again(): void
    {
        $resolverCalls = [];
        $this->bindDnsResolver(function (string $host) use (&$resolverCalls): array {
            $resolverCalls[] = $host;

            return ['8.8.8.8'];
        });
        Http::preventStrayRequests();
        Http::fake([
            self::URL => Http::response('', 302, ['Location' => 'https://journals.example/paper']),
            'https://journals.example/paper' => Http::response('', 302, ['Location' => '/supplement']),
            'https://journals.example/supplement' => Http::response(
                '',
                302,
                ['Location' => 'https://library.example/record'],
            ),
            'https://library.example/record' => Http::response(
                '<main><article><p>Redirected publication content.</p></article></main>',
                200,
                ['Content-Type' => 'text/html'],
            ),
        ]);

        $content = app(WebPageContentService::class)->getContent(self::URL);

        $this->assertStringContainsString('Redirected publication content.', $content);
        $this->assertSame([
            'asaxiy.uz',
            'journals.example',
            'journals.example',
            'library.example',
        ], $resolverCalls);
        Http::assertSentCount(4);
    }

    public function test_rejects_a_redirect_to_http_before_sending_the_second_request(): void
    {
        $this->fakePage('', ['8.8.8.8'], 302, ['Location' => 'http://journals.example/article']);

        try {
            app(WebPageContentService::class)->getContent(self::URL);
            $this->fail('An HTTP redirect should be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('443-portdagi HTTPS', $exception->getMessage());
        }

        Http::assertSentCount(1);
    }

    public function test_rejects_a_redirect_to_a_non_443_port_before_sending_the_second_request(): void
    {
        $this->fakePage('', ['8.8.8.8'], 302, ['Location' => 'https://journals.example:8443/article']);

        try {
            app(WebPageContentService::class)->getContent(self::URL);
            $this->fail('A redirect to a non-443 port should be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('443-portdagi HTTPS', $exception->getMessage());
        }

        Http::assertSentCount(1);
    }

    public function test_rejects_a_redirect_to_a_non_public_address_before_sending_the_second_request(): void
    {
        $resolverCalls = [];
        $this->bindDnsResolver(function (string $host) use (&$resolverCalls): array {
            $resolverCalls[] = $host;

            return $host === 'asaxiy.uz' ? ['8.8.8.8'] : ['127.0.0.1'];
        });
        Http::preventStrayRequests();
        Http::fake([
            self::URL => Http::response('', 302, ['Location' => 'https://internal.example/private']),
        ]);

        try {
            app(WebPageContentService::class)->getContent(self::URL);
            $this->fail('A redirect to a private address should be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('maxsus yoki ichki IP', $exception->getMessage());
        }

        $this->assertSame(['asaxiy.uz', 'internal.example'], $resolverCalls);
        Http::assertSentCount(1);
    }

    public function test_rejects_a_fourth_redirect_without_sending_a_fifth_request(): void
    {
        $requestCount = 0;
        Http::preventStrayRequests();
        $this->bindDnsResolver(fn (string $host): array => ['8.8.8.8']);
        Http::fake([
            'https://asaxiy.uz/*' => function () use (&$requestCount) {
                $requestCount++;

                return Http::response('', 302, ['Location' => '/next']);
            },
        ]);

        try {
            app(WebPageContentService::class)->getContent(self::URL);
            $this->fail('More than three redirects should be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('3 tadan ortiq', $exception->getMessage());
        }

        $this->assertSame(4, $requestCount);
        Http::assertSentCount(4);
    }

    public function test_returns_clear_errors_for_restricted_missing_and_failed_pages(): void
    {
        Http::preventStrayRequests();
        $this->bindDnsResolver(fn (string $host): array => ['8.8.8.8']);
        $status = 403;
        $requestCount = 0;

        Http::fake([
            'https://asaxiy.uz/*' => function () use (&$status, &$requestCount) {
                $requestCount++;

                return Http::response('<p>Server response</p>', $status, [
                    'Content-Type' => 'text/html',
                ]);
            },
        ]);

        foreach ([
            401 => 'kirish cheklangan',
            403 => 'kirish cheklangan',
            429 => 'kirish cheklangan',
            404 => 'topilmadi',
            410 => 'topilmadi',
            503 => 'serveri muvaffaqiyatli javob bermadi',
        ] as $responseStatus => $expectedMessage) {
            $status = $responseStatus;

            try {
                app(WebPageContentService::class)->getContent(self::URL);
                $this->fail('An unsuccessful page response should be rejected.');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString($expectedMessage, $exception->getMessage());
                $this->assertInstanceOf(WebPageFetchException::class, $exception);
                $this->assertSame($responseStatus, $exception->httpStatus);
            }
        }

        $this->assertSame(6, $requestCount);
    }

    public function test_rejects_non_html_responses(): void
    {
        $this->fakePage('not html', ['8.8.8.8'], 200, [
            'Content-Type' => 'application/pdf',
        ]);

        try {
            app(WebPageContentService::class)->getContent(self::URL);
            $this->fail('Non-HTML content should be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('HTML web-sahifa emas', $exception->getMessage());
        }
    }

    public function test_rejects_pages_over_two_megabytes(): void
    {
        $this->fakePage(
            str_repeat('A', 2 * 1024 * 1024 + 1),
            ['8.8.8.8'],
            200,
            ['Content-Type' => 'text/html'],
        );

        try {
            app(WebPageContentService::class)->getContent(self::URL);
            $this->fail('A response larger than 2 MB should be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('2 MB', $exception->getMessage());
        }
    }

    public function test_rejects_responses_declaring_a_size_over_two_megabytes(): void
    {
        $this->fakePage(
            '<p>Small response</p>',
            ['8.8.8.8'],
            200,
            [
                'Content-Type' => 'text/html',
                'Content-Length' => (string) (2 * 1024 * 1024 + 1),
            ],
        );

        try {
            app(WebPageContentService::class)->getContent(self::URL);
            $this->fail('An oversized Content-Length should be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('2 MB', $exception->getMessage());
        }
    }

    public function test_rejects_compressed_responses(): void
    {
        $this->fakePage(
            '<p>Compressed response</p>',
            ['8.8.8.8'],
            200,
            [
                'Content-Type' => 'text/html',
                'Content-Encoding' => 'gzip',
            ],
        );

        try {
            app(WebPageContentService::class)->getContent(self::URL);
            $this->fail('Compressed responses should be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Siqilgan web-sahifa', $exception->getMessage());
        }
    }

    public function test_public_book_page_with_a_protected_review_form_can_be_read_without_submitting_it(): void
    {
        $this->fakePage(<<<'HTML'
            <meta property="og:title" content="Web technologies">
            <main>
                <h1>Web technologies</h1>
                <div class="product__description"><p>Laboratory exercises</p></div>
                <form id="review-form"><div class="g-recaptcha">Review control</div></form>
            </main>
            <script>document.querySelector('.g-recaptcha')</script>
            HTML);

        $content = app(WebPageContentService::class)->getContent(self::URL);

        $this->assertStringContainsString('Laboratory exercises', $content);
        $this->assertStringNotContainsString('Review control', $content);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET' && $request->url() === self::URL);
    }

    public function test_review_form_does_not_hide_a_separate_page_challenge(): void
    {
        $this->fakePage(<<<'HTML'
            <meta property="og:title" content="Book">
            <main>
                <h1>Book</h1>
                <div class="product__description">Description</div>
                <form id="review-form"><div class="g-recaptcha"></div></form>
                <div class="g-recaptcha"></div>
            </main>
            HTML);

        $this->expectException(WebPageFetchException::class);
        $this->expectExceptionMessage('CAPTCHA');
        app(WebPageContentService::class)->getContent(self::URL);
    }

    public function test_challenge_response_header_is_respected_even_with_http_200(): void
    {
        $this->fakePage('<h1>Book</h1>', headers: ['Content-Type' => 'text/html', 'cf-mitigated' => 'challenge']);

        $this->expectException(WebPageFetchException::class);
        $this->expectExceptionMessage('CAPTCHA');
        app(WebPageContentService::class)->getContent(self::URL);
    }

    public function test_rejects_captcha_pages_without_attempting_to_bypass_them(): void
    {
        $this->fakePage('<html><body><div class="g-recaptcha">CAPTCHA</div></body></html>');

        try {
            app(WebPageContentService::class)->getContent(self::URL);
            $this->fail('A CAPTCHA page should be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('CAPTCHA', $exception->getMessage());
            $this->assertStringContainsString('chetlab o‘tmaymiz', $exception->getMessage());
        }
    }

    public function test_recommends_an_alternative_when_no_useful_page_content_is_found(): void
    {
        $this->fakePage('<html><head><title> </title></head><body><nav>Navigation</nav></body></html>');

        try {
            app(WebPageContentService::class)->getContent(self::URL);
            $this->fail('A page without useful content should be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('foydali nashr ma’lumoti topilmadi', $exception->getMessage());
            $this->assertStringContainsString('matn yoki tasvir', $exception->getMessage());
        }
    }

    public function test_reports_connection_failures_without_retrying_or_leaking_page_data(): void
    {
        Http::preventStrayRequests();
        $this->bindDnsResolver(fn (string $host): array => ['8.8.8.8']);
        $requestCount = 0;

        Http::fake([
            'https://asaxiy.uz/*' => function () use (&$requestCount) {
                $requestCount++;

                return Http::failedConnection();
            },
        ]);

        try {
            app(WebPageContentService::class)->getContent(self::URL);
            $this->fail('A failed connection should produce a user-facing error.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('serveri javob bermadi', $exception->getMessage());
            $this->assertStringNotContainsString(self::URL, $exception->getMessage());
        }

        $this->assertSame(1, $requestCount);
    }

    public function test_extracts_url_content_and_reuses_the_primary_model_failover(): void
    {
        config([
            'services.gemini.model' => self::MODEL,
            'services.gemini.fallback_model' => self::FALLBACK_MODEL,
        ]);
        $this->fakePage(
            '<title>Web title</title><main><article><p>Extracted publication content.</p></article></main>',
        );
        $attempts = [];

        PublicationExtractor::fake(function ($prompt, $attachments, $provider, string $model) use (&$attempts): array {
            $attempts[] = ['prompt' => $prompt, 'model' => $model];

            if ($model === self::MODEL) {
                throw RateLimitedException::forProvider('gemini', 429);
            }

            return $this->publicationResponse();
        });

        $result = app(PublicationExtractionService::class)->extractFromUrl(self::URL);

        $this->assertSame([
            ['prompt' => $attempts[0]['prompt'], 'model' => self::MODEL],
            ['prompt' => $attempts[0]['prompt'], 'model' => self::FALLBACK_MODEL],
        ], $attempts);
        $this->assertSame('Extracted publication', $result['title']);
        PublicationExtractor::assertPrompted(
            fn (AgentPrompt $prompt): bool => $prompt->model === self::FALLBACK_MODEL
                && $prompt->contains('Page title: Web title')
                && $prompt->contains('Extracted publication content.'),
        );
        Http::assertSent(fn (Request $request): bool => $request->url() === self::URL);
    }

    /**
     * @param  list<string>  $addresses
     * @param  array<string, string>  $headers
     */
    private function fakePage(
        string $html,
        array $addresses = ['8.8.8.8'],
        int $status = 200,
        array $headers = ['Content-Type' => 'text/html; charset=UTF-8'],
    ): void {
        Http::preventStrayRequests();
        $this->bindDnsResolver(fn (string $host): array => $addresses);

        Http::fake([
            'https://asaxiy.uz/*' => Http::response($html, $status, $headers),
        ]);
    }

    private function bindDnsResolver(\Closure $resolver): void
    {
        $this->app->instance(WebPageContentService::class, new WebPageContentService($resolver));
    }

    /**
     * @return array<string, mixed>
     */
    private function publicationResponse(): array
    {
        return [
            'title' => 'Extracted publication',
            'abstract' => null,
            'authors' => null,
            'source' => null,
            'year' => null,
            'academic_year' => null,
            'pages' => null,
            'doi' => null,
            'language' => null,
            'indexed_database' => null,
            'category' => null,
            'citation' => null,
            'citation_format' => null,
        ];
    }
}
