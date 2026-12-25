@php
  $hasCarousel = $onlineBooks->count() > 1;
@endphp
<section class="container mt-4" aria-label="{{ __('Books by the author') }}">
  <div id="online-books" @class(['online-books', 'carousel slide carousel-fade' => $hasCarousel])
    @if ($hasCarousel) data-bs-interval="8000" data-bs-pause="false" @endif>
    <div @class(['online-books-list', 'carousel-inner' => $hasCarousel])>
      @foreach ($onlineBooks as $book)
        <article @class(['online-book', 'carousel-item' => $hasCarousel, 'active' => $hasCarousel && $loop->first])>
          <div class="online-book-art">
            @if ($book->cover_image)
              <img class="online-book-cover" src="{{ asset('storage/'.$book->cover_image) }}"
                alt="{{ __('Book cover') }} — {{ $book->title }}" />
            @else
              <div class="online-book-cover online-book-placeholder" aria-hidden="true">
                <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3">
                  <path d="M12 6Q7 3 2 5v14q5-2 10 1 5-3 10-1V5q-5-2-10 1v14" />
                </svg>
              </div>
            @endif
          </div>
          <div class="online-book-details">
            <h2 class="online-book-label">{{ __('Books by the author') }}</h2>
            <h3 class="online-book-title" title="{{ $book->title }}">{{ $book->title }}</h3>
            @if (filled($book->authors))
              <p class="online-book-authors fw-semibold mb-2">{{ $book->authors }}</p>
            @endif
            @if (filled($description = $book->translated('description')))
              <p class="online-book-description mb-0">{{ \Illuminate\Support\Str::limit($description, 240, '…', preserveWords: true) }}</p>
            @endif
            <div class="online-book-actions d-flex align-items-center flex-wrap gap-2 gap-sm-3 mt-3">
              <a href="{{ $book->book_url }}" target="_blank" rel="noopener noreferrer"
                class="btn online-book-link d-inline-flex align-items-center gap-2 rounded-pill px-3 px-sm-4 py-2 fw-semibold">
                {{ __('View book') }}
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                  <path d="M3 13 13 3M4 3h9v9" />
                </svg>
              </a>
              <span class="small fw-semibold">{{ $book->store_name ?: parse_url($book->book_url, PHP_URL_HOST) }}</span>
            </div>
          </div>
        </article>
      @endforeach
    </div>
    @if ($hasCarousel)
      <div class="online-books-controls d-flex align-items-center justify-content-center gap-2">
        <button type="button" class="btn" data-bs-target="#online-books" data-bs-slide="prev" aria-label="{{ __('Previous book') }}">
          <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="m12 3-6 6 6 6" />
          </svg>
        </button>
        <div class="carousel-indicators position-static flex-wrap m-0">
          @foreach ($onlineBooks as $book)
            <button type="button" data-bs-target="#online-books" data-bs-slide-to="{{ $loop->index }}"
              @if ($loop->first) class="active" aria-current="true" @endif
              aria-label="{{ __('Show book :number', ['number' => $loop->iteration]) }}"></button>
          @endforeach
        </div>
        <button type="button" class="btn" data-bs-target="#online-books" data-bs-slide="next" aria-label="{{ __('Next book') }}">
          <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="m6 3 6 6-6 6" />
          </svg>
        </button>
        <button type="button" class="btn" data-pause-label="{{ __('Pause automatic rotation') }}"
          data-resume-label="{{ __('Resume automatic rotation') }}" aria-label="{{ __('Pause automatic rotation') }}">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
            <path class="pause-icon" d="M3 2h4v12H3zm6 0h4v12H9z" />
            <path class="play-icon" d="M3 1v14l11-7z" />
          </svg>
        </button>
      </div>
    @endif
  </div>
  @if ($hasCarousel)
    <script src="{{ asset('js/online-books-carousel.js') }}" defer></script>
  @endif
</section>
