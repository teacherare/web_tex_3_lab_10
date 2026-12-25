@extends('admin.layouts.app')
@section('title', __('Home'))
@section('content')
<div class="mb-4">
    <h2 class="h3 mb-1">{{ __('Home page content') }}</h2>
    <p class="text-body-secondary mb-0">{{ __('Edit the main profile information displayed on the public Home page.') }}</p>
</div>
<form action="{{ url('/admin/home') }}" method="POST" enctype="multipart/form-data" class="card shadow-sm">
    @csrf
    @method('PUT')
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">{{ __('Full name') }}</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $profile->name ?? '') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">{{ __('Position (EN)') }}</label>
                <input type="text" name="position" class="form-control" value="{{ old('position', $profile->position ?? '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ __('Phone') }}</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone', $profile->phone ?? '') }}">
            </div>
            <div class="col-md-8">
                <label class="form-label">{{ __('Photo') }}</label>
                <input type="file" name="photo" class="form-control">
                @if ($profile->photo)
                <img src="{{ asset('storage/' . $profile->photo) }}"
                    alt="{{ __('Current profile photo') }}"
                    class="img-thumbnail mt-2"
                    width="120">
                @endif
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ __('Student email') }}</label>
                <input type="email" name="student_email" class="form-control" value="{{ old('student_email', $profile->student_email ?? '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ __('Research email') }}</label>
                <input type="email" name="research_email" class="form-control" value="{{ old('research_email', $profile->research_email ?? '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ __('University email') }}</label>
                <input type="email" name="university_email" class="form-control" value="{{ old('university_email', $profile->university_email ?? '') }}">
            </div>
            <div class="col-12">
                <label class="form-label">{{ __('Short introduction (EN)') }}</label>
                <textarea name="short_intro" rows="7" class="form-control">{{ old('short_intro', $profile->short_intro ?? '') }}</textarea>
            </div>

    @include('admin.partials.translation-fields', [
        'record' => $profile ?? null,
        'fields' => [
            'position' => ['Position', 'input'],
            'short_intro' => ['Short introduction', 'textarea'],
        ],
        'automaticFields' => ['position', 'short_intro'],
    ])
        </div>
    </div>
    <div class="card-footer d-flex justify-content-end">
        <button type="submit" class="btn btn-primary">{{ __('Save changes') }}</button>
    </div>
</form>
@endsection