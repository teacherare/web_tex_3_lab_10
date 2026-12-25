<?php

namespace Tests\Feature;

use App\Models\OnlineBook;
use App\Models\User;
use App\Services\WebPageContentService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class OnlineBookControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->instance(WebPageContentService::class, new WebPageContentService(
            fn (string $host): array => $host === 'books.example' ? ['8.8.8.8'] : ['10.0.0.1'],
        ));
    }

    public function test_guest_and_inactive_administrator_cannot_manage_books(): void
    {
        $this->get(route('admin.online-books.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => false]))
            ->post(route('admin.online-books.store'), [])->assertRedirect(route('login'));
        $this->assertDatabaseCount('online_books', 0);
    }

    #[TestWith(['standard_user'])]
    #[TestWith(['extended_user'])]
    public function test_rejects_non_admin_book_requests_with_403(string $role): void
    {
        $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => true]));
        $this->get(route('admin.online-books.index'))->assertForbidden();
        $this->postJson(route('admin.online-books.extract'), [])->assertForbidden();
        $this->post(route('admin.online-books.store'), [])->assertForbidden();
        Http::assertNothingSent();
        $this->assertDatabaseCount('online_books', 0);
    }

    public function test_admin_creates_an_inactive_book_and_can_review_translate_and_reorder_it(): void
    {
        $this->actingAs($this->admin());
        $this->get(route('admin.online-books.create'))->assertOk()
            ->assertSee(route('admin.online-books.extract'))
            ->assertSee('data-translation-fields="description"', false)
            ->assertSee('js/online-books.js');
        $this->post(route('admin.online-books.store'), [
            'title' => 'New <script>alert(1)</script>',
            'book_url' => 'https://books.example/book',
            'description' => 'English description',
            'translations' => ['uz' => ['description' => 'O‘zbekcha tavsif']],
            'cover_url' => 'https://127.0.0.1/hidden',
        ])->assertRedirectToRoute('admin.online-books.index');

        $book = OnlineBook::query()->sole();
        $this->assertFalse($book->is_active);
        $this->assertSame(0, $book->sort_order);
        $this->assertNull($book->cover_image);
        $this->withSession(['locale' => 'uz'])->get(route('admin.online-books.show', $book))
            ->assertOk()->assertSee('O‘zbekcha tavsif')->assertSee($book->title)
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('admin.online-books.edit', $book))->assertOk()->assertSee('English description');
        $this->put(route('admin.online-books.update', $book), [
            'book_url' => $book->book_url, 'title' => 'Updated book', 'is_active' => 1, 'sort_order' => 10,
        ])->assertRedirectToRoute('admin.online-books.index');
        $this->assertTrue($book->refresh()->is_active);
        OnlineBook::factory()->create(['title' => 'Earlier book', 'sort_order' => 2]);
        $this->get(route('admin.online-books.index'))->assertOk()->assertSeeInOrder(['Earlier book', 'Updated book']);
        $this->put(route('admin.online-books.update', $book), [
            'book_url' => $book->book_url, 'title' => $book->title, 'is_active' => 0,
        ])->assertRedirectToRoute('admin.online-books.index');
        $this->assertFalse($book->refresh()->is_active);
        Http::assertNothingSent();
    }

    public function test_admin_can_replace_a_cover_and_delete_the_book_and_its_file(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $data = ['title' => 'Travel', 'book_url' => 'https://books.example/travel'];
        $this->post(route('admin.online-books.store'), $data + [
            'cover_image' => UploadedFile::fake()->image('first.png'),
        ])->assertRedirectToRoute('admin.online-books.index');
        $book = OnlineBook::query()->sole();
        $original = $book->cover_image;
        Storage::disk('public')->assertExists($original);

        $this->put(route('admin.online-books.update', $book), $data)->assertSessionHasNoErrors();
        $this->assertSame($original, $book->refresh()->cover_image);
        $this->put(route('admin.online-books.update', $book), $data + [
            'cover_image' => UploadedFile::fake()->image('second.jpg'),
        ])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($original);
        Storage::disk('public')->assertExists($book->refresh()->cover_image);

        $this->delete(route('admin.online-books.destroy', $book))->assertRedirectToRoute('admin.online-books.index');
        $this->assertModelMissing($book);
        Storage::disk('public')->assertMissing($book->cover_image);
    }

    public function test_rejects_invalid_book_fields_and_internal_links_before_saving(): void
    {
        $this->actingAs($this->admin());
        $this->post(route('admin.online-books.store'), [
            'book_url' => 'http://books.example/', 'sort_order' => -1,
            'is_active' => 'bad', 'translations' => ['uz' => ['title' => 'Changed']],
        ])->assertSessionHasErrors(['title', 'book_url', 'sort_order', 'is_active', 'translations.uz']);
        $this->post(route('admin.online-books.store'), [
            'title' => 'Internal', 'book_url' => 'https://private.example/',
        ])->assertSessionHasErrors(['book_url' => __('Enter a public HTTPS book link.')]);
        $this->assertDatabaseCount('online_books', 0);
    }

    public function test_rejects_disguised_or_oversized_cover_without_writing_a_file(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        foreach ([
            UploadedFile::fake()->createWithContent('fake.png', '<svg onload="alert(1)"/>')->mimeType('image/png'),
            UploadedFile::fake()->image('huge.jpg')->size(2049),
        ] as $file) {
            $this->post(route('admin.online-books.store'), [
                'title' => 'Book', 'book_url' => 'https://books.example/book', 'cover_image' => $file,
            ])->assertSessionHasErrors('cover_image');
        }

        $this->assertDatabaseCount('online_books', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_translation_returns_editable_text_without_creating_a_book(): void
    {
        config(['services.gemini.key' => 'test', 'services.gemini.model' => 'test-model']);
        Http::fake(['https://generativelanguage.googleapis.com/v1beta/models/test-model:generateContent' => Http::response([
            'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => '{"translations":["Sayohat"]}']]]]],
        ])]);
        $this->actingAs($this->admin())->postJson(route('admin.translation.translate'), [
            'source' => 'en', 'target' => 'uz', 'texts' => ['Travel'],
        ])->assertOk()->assertExactJson(['translations' => ['Sayohat']]);
        Http::assertSentCount(1);
        $this->assertDatabaseCount('online_books', 0);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }
}
