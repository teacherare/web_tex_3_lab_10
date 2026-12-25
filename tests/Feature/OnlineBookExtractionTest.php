<?php

namespace Tests\Feature;

use App\Ai\Agents\OnlineBookExtractor;
use App\Models\OnlineBook;
use App\Models\User;
use App\Services\WebPageContentService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Prompts\AgentPrompt;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class OnlineBookExtractionTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const URL = 'https://asaxiy.uz/product/book';

    private const SUMMARY = 'This practical book introduces gardeners to the seasonal rhythms of a small garden. Readers learn how to prepare the soil, choose seeds, plan planting dates and care for young plants. The guide is intended for beginners who want to grow vegetables at home.';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.gemini.model' => 'primary', 'services.gemini.fallback_model' => 'backup']);
        Http::preventStrayRequests();
        $this->instance(WebPageContentService::class, new WebPageContentService(
            fn (string $host): array => $host === 'internal.example' ? ['192.168.1.2'] : ['8.8.8.8'],
        ));
    }

    public function test_preview_uses_failover_and_only_saves_the_confirmed_cover_on_submission(): void
    {
        Storage::fake('public');
        $this->signIn();
        $bytes = UploadedFile::fake()->image('cover.png', 30, 50)->get();
        Http::fake([
            self::URL => Http::response(<<<'HTML'
                <meta property="og:image" content="../covers/first.png">
                <h1>Ali Vali: Bog‘ yaratish</h1>
                <table><tr><th>Muallif</th><td>Ali Vali</td></tr></table>
                <div class="product-description">A practical beginner's guide to vegetable gardening at home, soil preparation, seed selection, planting dates and plant care.
                  <div class="reviews">Customer reviews should be excluded</div>
                </div>
                <div class="related">Other unrelated titles</div>
                HTML, 200, ['Content-Type' => 'text/html']),
            'https://asaxiy.uz/covers/first.png' => Http::response($bytes, 200, ['Content-Type' => 'image/png']),
        ]);
        $models = [];
        OnlineBookExtractor::fake(function (string $prompt, Collection $attachments, mixed $provider, string $model) use (&$models): array {
            $models[] = $model;
            if ($model === 'primary') {
                throw RateLimitedException::forProvider('gemini', 429);
            }

            return [
                'title' => 'Invented translation', 'authors' => 'Unknown',
                'store_name' => 'Wrong store', 'description' => self::SUMMARY,
            ];
        })->preventStrayPrompts();

        $response = $this->postJson(route('admin.online-books.extract'), ['book_url' => self::URL])
            ->assertOk()->assertExactJson(['data' => [
                'title' => 'Bog‘ yaratish', 'authors' => 'Ali Vali', 'store_name' => 'Asaxiy.uz',
                'description' => self::SUMMARY, 'ai_unavailable' => false,
                'cover_preview' => 'data:image/png;base64,'.base64_encode($bytes),
            ]]);
        $this->assertSame(['primary', 'backup'], $models);
        OnlineBookExtractor::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->contains('vegetable gardening')
            && ! $prompt->contains('Customer reviews') && ! $prompt->contains('unrelated titles'));
        $this->assertDatabaseCount('online_books', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $preview = $response->json('data.cover_preview');
        $this->post(route('admin.online-books.store'), [
            'title' => 'Edited title', 'book_url' => self::URL,
            'cover_image' => UploadedFile::fake()->createWithContent('cover.png', base64_decode(explode(',', $preview)[1])),
        ])->assertRedirectToRoute('admin.online-books.index');
        $book = OnlineBook::query()->sole();
        $this->assertSame('Edited title', $book->title);
        $this->assertSame($bytes, Storage::disk('public')->get($book->cover_image));
        Http::assertSentCount(2);
    }

    public function test_json_ld_graph_provides_book_and_store_metadata_even_if_ai_is_unavailable(): void
    {
        $this->signIn();
        Http::fake([
            'https://books.example/item' => Http::response(<<<'HTML'
                <script type="application/ld+json">
                {"@graph":[{"@type":"WebSite","name":"Example Books"},
                {"@type":"Book","name":"Original Title","author":[{"name":"Anne"},{"name":"Bob"}],
                 "image":{"contentUrl":"//internal.example/cover.jpg"}}]}
                </script>
                HTML, 200, ['Content-Type' => 'text/html']),
        ]);
        OnlineBookExtractor::fake(function (): never {
            throw new RuntimeException('Private technical message');
        });
        $this->postJson(route('admin.online-books.extract'), ['book_url' => 'https://books.example/item'])
            ->assertOk()->assertExactJson(['data' => [
                'title' => 'Original Title', 'authors' => 'Anne, Bob', 'store_name' => 'Example Books',
                'description' => null, 'cover_preview' => null, 'ai_unavailable' => true,
            ]]);
        Http::assertSentCount(1);
    }

    public function test_product_page_keeps_the_main_title_and_excludes_other_products_and_endorsements(): void
    {
        $this->signIn();
        Http::fake([self::URL => Http::response(<<<'HTML'
            <h1>Gardening: First Steps</h1>
            <script type="application/ld+json">[
              {"@type":"Product","name":"Unrelated","author":"Another author","image":"/unrelated.jpg"},
              {"@type":"Product","name":"Gardening: First Steps","author":"Ali Vali"}
            ]</script>
            <h2>Mahsulot ta'rifi</h2>
            <div>Growing vegetables for beginners. Kitob haqida OAV va mashhurlar: celebrity endorsement</div>
            HTML, 200, ['Content-Type' => 'text/html'])]);
        OnlineBookExtractor::fake([[
            'title' => 'First Steps', 'authors' => 'Gardening', 'description' => null, 'store_name' => null,
        ]]);

        $this->postJson(route('admin.online-books.extract'), ['book_url' => self::URL])->assertOk()
            ->assertJsonPath('data.title', 'Gardening: First Steps')
            ->assertJsonPath('data.authors', 'Ali Vali')->assertJsonPath('data.cover_preview', null);
        OnlineBookExtractor::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->contains('Growing vegetables')
            && ! $prompt->contains('Unrelated') && ! $prompt->contains('celebrity endorsement'));
        Http::assertSentCount(1);
    }

    public function test_unavailable_store_returns_503_without_exposing_its_response(): void
    {
        $this->signIn();
        Http::fake([self::URL => Http::response('Internal store details', 502)]);
        OnlineBookExtractor::fake()->preventStrayPrompts();
        $this->postJson(route('admin.online-books.extract'), ['book_url' => self::URL])
            ->assertServiceUnavailable()
            ->assertJsonPath('message', __('The online store returned HTTP :status. Try again later.', ['status' => 502]))
            ->assertDontSee('Internal store details');
        OnlineBookExtractor::assertNeverPrompted();
    }

    public function test_connection_failure_returns_503_before_ai_analysis(): void
    {
        $this->signIn();
        Http::fake([self::URL => Http::failedConnection()]);
        OnlineBookExtractor::fake()->preventStrayPrompts();

        $this->postJson(route('admin.online-books.extract'), ['book_url' => self::URL])
            ->assertServiceUnavailable()
            ->assertJsonPath('message', __('Could not connect to the online store. Check the connection or enter the book manually.'));
        OnlineBookExtractor::assertNeverPrompted();
    }

    #[TestWith(['https://localhost/book'])]
    #[TestWith(['https://127.0.0.1/book'])]
    #[TestWith(['https://internal.example/book'])]
    #[TestWith(['https://asaxiy.uz:8080/book'])]
    #[TestWith(['http://asaxiy.uz/book'])]
    public function test_private_or_insecure_page_returns_422_before_http_or_ai(string $url): void
    {
        $this->signIn();
        OnlineBookExtractor::fake()->preventStrayPrompts();
        $this->postJson(route('admin.online-books.extract'), ['book_url' => $url])->assertUnprocessable();
        Http::assertNothingSent();
        OnlineBookExtractor::assertNeverPrompted();
    }

    public function test_protected_page_returns_422_without_sending_its_contents_to_ai(): void
    {
        $this->signIn();
        OnlineBookExtractor::fake()->preventStrayPrompts();
        Http::fake([self::URL => Http::response('<h1>Verify you are human</h1>', 200, ['Content-Type' => 'text/html'])]);
        $this->postJson(route('admin.online-books.extract'), ['book_url' => self::URL])
            ->assertUnprocessable()->assertJsonPath('message', __('Could not read this book page. Check the link or enter the details manually.'));
        OnlineBookExtractor::assertNeverPrompted();
    }

    #[TestWith(['redirect'])]
    #[TestWith(['oversized'])]
    #[TestWith(['disguised'])]
    public function test_unsafe_image_is_omitted_and_unverified_ai_fields_remain_empty(string $case): void
    {
        $this->signIn();
        Http::fake([
            self::URL => Http::response('<meta property="og:title" content="A book"><meta property="og:image" content="/cover.jpg">', 200, ['Content-Type' => 'text/html']),
            'https://asaxiy.uz/cover.jpg' => match ($case) {
                'redirect' => Http::response('', 302, ['Location' => 'https://169.254.169.254/private']),
                'oversized' => Http::response(str_repeat('a', 2097153), 200, ['Content-Type' => 'image/jpeg']),
                'disguised' => Http::response('<html>not a cover</html>', 200, ['Content-Type' => 'image/jpeg']),
            },
        ]);
        OnlineBookExtractor::fake([[
            'title' => 'New title', 'authors' => 'Ghost', 'store_name' => null,
            'description' => self::SUMMARY,
        ]]);
        $this->postJson(route('admin.online-books.extract'), ['book_url' => self::URL])
            ->assertOk()->assertJsonPath('data.title', 'A book')->assertJsonPath('data.authors', null)
            ->assertJsonPath('data.description', null)->assertJsonPath('data.cover_preview', null);
        Http::assertSentCount(2);
    }

    #[TestWith(['Too short'])]
    #[TestWith([self::SUMMARY.' Discount 20%'])]
    #[TestWith([self::SUMMARY.' '.self::SUMMARY])]
    public function test_summary_length_and_promotional_content_are_checked_before_preview(string $description): void
    {
        $this->signIn();
        Http::fake([self::URL => Http::response('<h1>Book</h1><meta name="description" content="Gardening for beginners">', 200, ['Content-Type' => 'text/html'])]);
        OnlineBookExtractor::fake([['title' => 'Book', 'authors' => null, 'store_name' => null, 'description' => $description]]);
        $this->postJson(route('admin.online-books.extract'), ['book_url' => self::URL])
            ->assertOk()->assertJsonPath('data.description', null)->assertJsonPath('data.ai_unavailable', false);
    }

    private function signIn(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]));
    }
}
