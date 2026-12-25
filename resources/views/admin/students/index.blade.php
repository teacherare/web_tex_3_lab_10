@extends('admin.layouts.app')
@section('title', __('Students'))
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="h3 mb-1">{{ __('Students') }}</h2>
        <p class="text-body-secondary mb-0">{{ __('Manage supervised students shown on the public Students page.') }}</p>
    </div>
    <a href="{{ url('/admin/students/create') }}" class="btn btn-primary">{{ __('Add new') }}</a>
    <a href="{{ route('admin.students.moderation.index') }}"
        class="btn btn-outline-primary">
        {{ __('Review submissions') }}
    </a>
</div>
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>{{ __('Category') }}</th>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Card text') }}</th>
                        <th class="text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students ?? [] as $student)
                    <tr>
                        <td>{{ $student->id }}</td>
                        <td>{{ __($student->category) }}</td>
                        <td>{{ $student->name }}</td>
                        <td>{{ $student->short_description ?? $student->description ?? '' }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ url('/admin/students/'.$student->id.'/edit') }}" class="btn btn-sm btn-outline-primary">{{ __('Edit') }}</a>
                            <form action="{{ url('/admin/students/'.$student->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm(this.dataset.confirm)" data-confirm="{{ __('Delete this record?') }}">{{ __('Delete') }}</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center text-body-secondary py-4">{{ __('No records found.') }}</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection