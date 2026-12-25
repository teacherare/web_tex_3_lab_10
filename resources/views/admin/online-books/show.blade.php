@extends('admin.layouts.app')
@section('title', $onlineBook->title)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <a href="{{ route('admin.online-books.index') }}" class="btn btn-outline-secondary">{{ __('Back') }}</a>
    <a href="{{ route('admin.online-books.edit', $onlineBook) }}" class="btn btn-primary">{{ __('Edit') }}</a>
</div>
<article class="card shadow-sm">
    <div class="card-body d-flex flex-wrap flex-md-nowrap gap-4">
        @if ($onlineBook->cover_image)
            <div><img class="rounded img-fluid" width="200" alt="{{ __('Book cover') }}" src="{{ asset('storage/'.$onlineBook->cover_image) }}"></div>
        @endif
        <div class="text-break flex-grow-1">
            <h2 class="h3">{{ $onlineBook->title }}</h2>
            <p class="text-body-secondary">{{ $onlineBook->authors }}</p>
            <p>{{ $onlineBook->translated('description') }}</p>
            <p>{{ __('Sort order') }} · {{ $onlineBook->sort_order }} · {{ $onlineBook->is_active ? __('Active') : __('Inactive') }}</p>
            <a href="{{ $onlineBook->book_url }}" target="_blank" rel="noopener noreferrer">{{ $onlineBook->store_name ?: __('Open book link') }}</a>
        </div>
    </div>
</article>
@endsection
