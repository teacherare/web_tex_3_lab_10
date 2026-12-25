<?php

namespace App\Http\Controllers;

use App\Models\OnlineBook;
use App\Services\OnlineBookCoverService;
use App\Services\OnlineBookExtractionService;
use App\Services\WebPageContentService;
use App\Services\WebPageFetchException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class OnlineBookController extends Controller
{
    public function __construct(
        private WebPageContentService $web,
        private OnlineBookCoverService $covers,
    ) {}

    public function index(): View
    {
        $books = OnlineBook::query()->orderBy('sort_order')->orderByDesc('id')->get();

        return view('admin.online-books.index', compact('books'));
    }

    public function create(): View
    {
        return view('admin.online-books.create', ['onlineBook' => new OnlineBook]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->saveBook($request, new OnlineBook);
    }

    public function show(OnlineBook $onlineBook): View
    {
        return view('admin.online-books.show', compact('onlineBook'));
    }

    public function edit(OnlineBook $onlineBook): View
    {
        return view('admin.online-books.edit', compact('onlineBook'));
    }

    public function update(Request $request, OnlineBook $onlineBook): RedirectResponse
    {
        return $this->saveBook($request, $onlineBook);
    }

    public function destroy(OnlineBook $onlineBook): RedirectResponse
    {
        if (! $onlineBook->delete()) {
            throw new RuntimeException('Online book could not be deleted.');
        }

        $this->covers->delete($onlineBook->cover_image);

        return redirect()->route('admin.online-books.index')->with('success', __('Book deleted.'));
    }

    public function extract(Request $request, OnlineBookExtractionService $service): JsonResponse
    {
        $data = $request->validate(['book_url' => $this->urlRules()]);

        try {
            $preview = $service->extract($data['book_url']);
        } catch (RuntimeException|\InvalidArgumentException $exception) {
            if ($exception instanceof WebPageFetchException && $exception->httpStatus === null) {
                return response()->json([
                    'message' => __('Could not connect to the online store. Check the connection or enter the book manually.'),
                ], 503);
            }

            if ($exception instanceof WebPageFetchException && $exception->httpStatus >= 500) {
                return response()->json([
                    'message' => __('The online store returned HTTP :status. Try again later.', ['status' => $exception->httpStatus]),
                ], 503);
            }

            return response()->json([
                'message' => __('Could not read this book page. Check the link or enter the details manually.'),
            ], 422);
        }

        return response()->json(['data' => $preview])->header('Cache-Control', 'no-store');
    }

    private function saveBook(Request $request, OnlineBook $book): RedirectResponse
    {
        $data = $request->validate([
            'book_url' => $this->urlRules(),
            'title' => ['required', 'string', 'max:500'],
            'authors' => ['nullable', 'string', 'max:2000'],
            'store_name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'translations' => ['sometimes', 'array:uz'],
            'translations.uz' => ['sometimes', 'array:description'],
            'translations.uz.description' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['sometimes', 'integer', 'between:0,4294967295'],
            'is_active' => ['sometimes', 'boolean'],
            'cover_image' => ['nullable', 'file', 'max:2048', 'image', 'mimes:jpg,jpeg,png,webp'],
        ]);

        if ($book->book_url !== $data['book_url'] && ! $this->web->isPublicUrl($data['book_url'])) {
            throw ValidationException::withMessages(['book_url' => __('Enter a public HTTPS book link.')]);
        }

        unset($data['cover_image']);
        $oldCover = $book->cover_image;
        $newCover = $request->hasFile('cover_image') ? $this->covers->store($request->file('cover_image')) : null;

        if ($newCover !== null) {
            $data['cover_image'] = $newCover;
        }

        try {
            if (! $book->fill($data)->save()) {
                throw new RuntimeException('Online book could not be saved.');
            }
        } catch (Throwable $exception) {
            $this->covers->delete($newCover);

            throw $exception;
        }

        if ($newCover !== null) {
            $this->covers->delete($oldCover);
        }

        return redirect()->route('admin.online-books.index')->with('success', __('Book saved.'));
    }

    /**
     * @return list<string>
     */
    private function urlRules(): array
    {
        return ['required', 'string', 'max:2048', 'url:https'];
    }
}
