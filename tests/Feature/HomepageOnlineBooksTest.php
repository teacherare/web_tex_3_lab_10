<?php

namespace Tests\Feature;

use App\Ai\Agents\OnlineBookExtractor;
use App\Models\OnlineBook;
use App\Models\ScientificMetric;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HomepageOnlineBooksTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    public function test_homepage_omits_the_entire_banner_without_active_books(): void
    {
        OnlineBook::factory()->create(['title' => 'Unpublished draft', 'is_active' => false]);

        $response = $this->withSession(['locale' => 'uz'])->get(route('home'));

        $response->assertOk()
            ->assertDontSee(['Unpublished draft', 'Muallif kitoblari', 'online-books']);
    }

    public function test_one_active_book_shows_a_localized_static_banner_between_intro_and_metrics(): void
    {
        OnlineBookExtractor::fake()->preventStrayPrompts();
        ScientificMetric::factory()->create();
        OnlineBook::factory()->create(['title' => 'Hidden book', 'is_active' => false]);
        OnlineBook::factory()->create([
            'is_active' => true,
            'title' => 'Algebra <script>',
            'authors' => 'A. Aliyev & B. Karimov',
            'cover_image' => 'online-books/covers/algebra.webp',
            'description' => 'English summary',
            'translations' => ['uz' => ['description' => 'O‘zbekcha <tavsif>']],
            'store_name' => 'Ilm & Kitob',
            'book_url' => 'https://books.example/algebra',
        ]);

        $response = $this->withSession(['locale' => 'uz'])->get(route('home'));

        $response->assertOk()
            ->assertSeeTextInOrder([
                'Qisqacha tanishtiruv', 'Muallif kitoblari', 'Algebra <script>',
                'A. Aliyev & B. Karimov', 'O‘zbekcha <tavsif>', 'Kitobni ko‘rish',
                'Ilm & Kitob', 'Ilmiy ko‘rsatkichlar',
            ])
            ->assertSeeHtml('src="'.asset('storage/online-books/covers/algebra.webp').'"')
            ->assertSeeHtml('href="https://books.example/algebra" target="_blank" rel="noopener noreferrer"')
            ->assertDontSeeHtml(['Hidden book', 'English summary', 'Algebra <script>', 'O‘zbekcha <tavsif>', 'carousel', 'data-bs-slide']);
        OnlineBookExtractor::assertNeverPrompted();
        Http::assertNothingSent();
    }

    public function test_two_books_enable_carousel_controls_and_show_english_content(): void
    {
        OnlineBook::factory()->create([
            'is_active' => true,
            'description' => 'English summary',
            'translations' => ['uz' => ['description' => 'O‘zbekcha tavsif']],
            'store_name' => null,
            'book_url' => 'https://shop.example/algebra',
        ]);
        OnlineBook::factory()->create(['is_active' => true, 'authors' => null, 'description' => null]);

        $response = $this->withSession(['locale' => 'en'])->get(route('home'));

        $response->assertOk()
            ->assertSeeText(['Books by the author', 'English summary', 'View book', 'shop.example'])
            ->assertDontSee('O‘zbekcha tavsif')
            ->assertSeeHtml([
                'data-bs-interval="8000"', 'data-bs-slide="prev"', 'data-bs-slide="next"',
                'data-bs-slide-to="0"', 'data-bs-slide-to="1"', 'aria-current="true"',
                'Pause automatic rotation', 'Resume automatic rotation', 'js/online-books-carousel.js',
            ])
            ->assertDontSeeHtml('data-bs-slide-to="2"');
    }

    public function test_carousel_orders_only_active_books_and_falls_back_to_the_original_description(): void
    {
        OnlineBook::factory()->count(3)->sequence(
            ['sort_order' => 30, 'title' => 'Third volume'],
            ['sort_order' => 10, 'title' => 'First volume', 'description' => 'Original summary'],
            ['sort_order' => 20, 'title' => 'Second volume'],
        )->create(['is_active' => true]);
        OnlineBook::factory()->create(['sort_order' => 15, 'title' => 'Hidden volume', 'is_active' => false]);

        $response = $this->withSession(['locale' => 'uz'])->get(route('home'));

        $response->assertOk()
            ->assertSeeTextInOrder(['First volume', 'Original summary', 'Second volume', 'Third volume'])
            ->assertSeeHtml(['data-bs-slide-to="2"', 'Oldingi kitob', 'Keyingi kitob', 'Avtomatik almashishni to‘xtatish'])
            ->assertDontSeeHtml(['Hidden volume', 'data-bs-slide-to="3"']);
    }
}
