@extends('admin.layouts.app')
@section('title', __('Online Books'))
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <h2 class="h3 mb-0">{{ __('Online Books') }}</h2>
    <a href="{{ route('admin.online-books.create') }}" class="btn btn-primary">{{ __('Add book') }}</a>
</div>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>{{ __('Sort order') }}</th>
                    <th>{{ __('Title') }}</th>
                    <th>{{ __('Online store') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th class="text-end">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($books as $book)
                    <tr>
                        <td>{{ $book->sort_order }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                @if ($book->cover_image)
                                    <img src="{{ asset('storage/'.$book->cover_image) }}" width="46" height="66" class="object-fit-contain rounded" loading="lazy" alt="">
                                @endif
                                <div>
                                    <a class="fw-semibold text-break" href="{{ route('admin.online-books.show', $book) }}">{{ $book->title }}</a>
                                    <div class="small text-body-secondary">{{ $book->authors }}</div>
                                </div>
                            </div>
                        </td>
                        <td><a href="{{ $book->book_url }}" target="_blank" rel="noopener noreferrer">{{ $book->store_name ?: __('Open book link') }}</a></td>
                        <td><span class="badge {{ $book->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $book->is_active ? __('Active') : __('Inactive') }}</span></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.online-books.edit', $book) }}">{{ __('Edit') }}</a>
                            <form action="{{ route('admin.online-books.destroy', $book) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm(this.dataset.confirm)" data-confirm="{{ __('Delete this record?') }}">{{ __('Delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-body-secondary py-4">{{ __('No records found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
