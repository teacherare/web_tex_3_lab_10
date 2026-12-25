@extends('admin.layouts.app')
@section('title', __('Messages'))
@section('content')
@if(session('success'))
    <div class="alert alert-success">{{ __(session('success')) }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h2 class="h3 mb-1">{{ __('Messages') }}</h2>
        <p class="text-body-secondary mb-0">{{ __('Review and organize messages submitted from the public Connection page.') }}</p>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.messages.index', array_merge(request()->only(['q', 'user_level', 'section']), ['status' => 'all'])) }}" class="btn {{ $activeStatus === 'all' ? 'btn-primary' : 'btn-outline-primary' }}">{{ __('All') }} <span class="badge text-bg-light">{{ $statusCounts->sum() }}</span></a>
            @foreach($statusLabels as $statusKey => $statusLabel)
                <a href="{{ route('admin.messages.index', array_merge(request()->only(['q', 'user_level', 'section']), ['status' => $statusKey])) }}" class="btn {{ $activeStatus === $statusKey ? 'btn-primary' : 'btn-outline-primary' }}">
                    {{ __($statusLabel) }}
                    <span class="badge text-bg-light">{{ $statusCounts[$statusKey] ?? 0 }}</span>
                </a>
            @endforeach
        </div>
    </div>
</div>


<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.messages.index') }}" class="row g-2 align-items-end">
            <input type="hidden" name="status" value="{{ $activeStatus }}">
            <div class="col-md">
                <label for="q" class="form-label">{{ __('Search') }}</label>
                <input id="q" type="search" name="q" value="{{ $q }}" maxlength="150" class="form-control" placeholder="{{ __('Name, email or message') }}">
            </div>
            <div class="col-md-auto">
                <button type="submit" class="btn btn-primary">{{ __('Search') }}</button>
                <a href="{{ route('admin.messages.index', ['status' => $activeStatus]) }}" class="btn btn-outline-secondary">{{ __('Reset') }}</a>
            </div>
        </form>
        <p class="text-body-secondary mt-2 mb-0">{{ $messages->total() }} {{ __('matching records. Status counts above refer to all records.') }}</p>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>#</th><th>{{ __('Status') }}</th><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Relationship') }}</th><th>{{ __('Date') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
                <tbody>
                @forelse ($messages as $message)
                    @php $messageStatus = $message->status ?? 'new'; @endphp
                    <tr>
                        <td>{{ $messages->firstItem() + $loop->index }}</td>
                        <td>
                            @if($messageStatus === 'new')
                                <span class="badge text-bg-primary">{{ __('New') }}</span>
                            @elseif($messageStatus === 'read')
                                <span class="badge text-bg-secondary">{{ __('Read') }}</span>
                            @else
                                <span class="badge text-bg-warning">{{ __('Needs reply') }}</span>
                            @endif
                        </td>
                        <td>{{ $message->ism }} {{ $message->fam }}</td>
                        <td>{{ $message->email }}</td>
                        <td>{{ $message->aloqa }}</td>
                        <td>{{ $message->created_at }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ url('/admin/messages/'.$message->id) }}" class="btn btn-sm btn-outline-primary">{{ __('View') }}</a>
                            <form action="{{ url('/admin/messages/'.$message->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" onclick="return confirm(this.dataset.confirm)" data-confirm="{{ __('Delete this message?') }}">{{ __('Delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-body-secondary py-4">{{ __('No messages found in this group.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="mt-3">
    {{ $messages->links('pagination::bootstrap-5') }}
</div>
@endsection