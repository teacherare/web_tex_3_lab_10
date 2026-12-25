<form action="{{ $onlineBook->exists ? route('admin.online-books.update', $onlineBook) : route('admin.online-books.store') }}"
      method="POST" enctype="multipart/form-data" class="card shadow-sm" id="online-book-form"
      data-extract-url="{{ route('admin.online-books.extract') }}"
      data-loading="{{ __('Analyzing...') }}"
      data-error="{{ __('Analysis failed.') }}"
      data-confirm="{{ __('Replace existing values in the selected fields?') }}"
      data-review="{{ __('Review the filled fields before saving.') }}"
      data-missing="{{ __('No values could be confidently identified.') }}"
      data-unavailable="{{ __('AI unavailable. Only page metadata is shown.') }}"
      data-no-cover="{{ __('No valid cover found. You can upload one below.') }}"
      data-invalid="{{ __('Invalid book cover.') }}">
    @csrf
    @if ($onlineBook->exists)
        @method('PUT')
    @endif
    <div class="card-body border-bottom bg-body-tertiary">
        <label for="book_url" class="form-label fw-semibold">{{ __('Book link') }}</label>
        <div class="d-flex gap-2 flex-wrap">
            <input type="url" class="form-control flex-grow-1 w-auto" name="book_url" id="book_url" required maxlength="2048"
                   placeholder="https://asaxiy.uz/product/…" value="{{ old('book_url', $onlineBook->book_url) }}">
            <button type="button" class="btn btn-primary" id="extract-book">{{ __('Get book details with AI') }}</button>
        </div>
        <div class="form-text">{{ __('Use a public product link you may share with the AI service.') }}</div>
        <div class="small mt-2" role="status" id="book-status"></div>
        <div id="book-results" class="mt-3" hidden>
            <h3 class="h6">{{ __('AI analysis preview') }}</h3>
            @foreach (['title' => 'Title', 'authors' => 'Authors', 'store_name' => 'Online store', 'description' => 'Description (EN)'] as $field => $label)
                <label class="form-check mb-2 text-break" hidden>
                    <input type="checkbox" class="form-check-input" data-book-field="{{ $field }}">
                    <strong>{{ __($label) }}</strong>
                    <span class="d-block"></span>
                </label>
            @endforeach
            <button type="button" id="apply-book" class="btn btn-outline-primary btn-sm">{{ __('Apply selected fields') }}</button>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-lg-8">
                <label class="form-label" for="title">{{ __('Title') }}</label>
                <input class="form-control" name="title" id="title" maxlength="500" required value="{{ old('title', $onlineBook->title) }}">
            </div>
            <div class="col-lg-4">
                <label class="form-label" for="store_name">{{ __('Online store') }}</label>
                <input class="form-control" name="store_name" id="store_name" maxlength="255" value="{{ old('store_name', $onlineBook->store_name) }}">
            </div>
            <div class="col-12">
                <label class="form-label" for="authors">{{ __('Authors') }}</label>
                <input class="form-control" name="authors" id="authors" maxlength="2000" value="{{ old('authors', $onlineBook->authors) }}">
            </div>
            <div class="col-12">
                <label class="form-label" for="description">{{ __('Description (EN)') }}</label>
                <textarea class="form-control" name="description" id="description" rows="5" maxlength="5000">{{ old('description', $onlineBook->description) }}</textarea>
            </div>
            @include('admin.partials.translation-fields', [
                'fields' => ['description' => ['Description', 'textarea']],
                'record' => $onlineBook,
                'automaticFields' => ['description'],
            ])
            <div class="col-lg-8">
                <label class="form-label" for="cover_image">{{ __('Book cover') }}</label>
                <input type="file" name="cover_image" class="form-control" id="cover_image" accept="image/jpeg,image/png,image/webp">
                <div class="form-text">{{ __('JPEG, PNG or WebP up to 2 MB.') }}</div>
                <div class="d-flex align-items-start flex-wrap gap-3 mt-2">
                    @if ($onlineBook->cover_image)
                        <figure>
                            <img class="img-thumbnail" width="110" src="{{ asset('storage/'.$onlineBook->cover_image) }}" alt="{{ __('Current image') }}">
                            <figcaption class="small">{{ __('Current image') }}</figcaption>
                        </figure>
                    @endif
                    <img id="manual-cover" width="120" class="img-thumbnail" alt="{{ __('Image preview') }}" hidden>
                    <div id="suggested-cover" hidden>
                        <img width="120" class="img-thumbnail" alt="{{ __('Image preview') }}">
                        <label class="form-check mt-2">
                            <input class="form-check-input" id="accept-cover" type="checkbox">
                            {{ __('Use this cover when saving') }}
                        </label>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <label class="form-label" for="sort_order">{{ __('Sort order') }}</label>
                <input class="form-control" type="number" name="sort_order" id="sort_order" required min="0" max="4294967295" value="{{ old('sort_order', $onlineBook->sort_order ?? 0) }}">
                <input type="hidden" name="is_active" value="0">
                <label class="form-check mt-3">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $onlineBook->is_active))>
                    {{ __('Active') }}
                </label>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex justify-content-between">
        <a href="{{ route('admin.online-books.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
    </div>
</form>
<script src="{{ asset('js/online-books.js') }}" defer></script>
