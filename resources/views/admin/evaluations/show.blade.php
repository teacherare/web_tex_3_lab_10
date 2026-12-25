@extends('admin.layouts.app')
@section('title', __('Evaluation details'))
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="h3 mb-1">{{ __('Evaluation details') }}</h2>
        <p class="text-body-secondary mb-0">{{ __('Visitor feedback and ratings.') }}</p>
    </div>
    <a href="{{ url('/admin/evaluations') }}" class="btn btn-outline-secondary">{{ __('Back') }}</a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header"><strong>{{ __('Evaluation status') }}</strong></div>
    <div class="card-body">
        <form action="{{ url('/admin/evaluations/'.($evaluation->id ?? '')) }}" method="POST" class="row g-2 align-items-end">
            @csrf
            @method('PATCH')
            <div class="col-md-6">
                <label class="form-label">{{ __('Status') }}</label>
                @php $evaluationStatus = $evaluation->status ?? 'new'; @endphp
                <select name="status" class="form-select">
                    <option value="new" @selected($evaluationStatus === 'new')>{{ __('New') }}</option>
                    <option value="read" @selected($evaluationStatus === 'read')>{{ __('Read') }}</option>
                    <option value="needs_reply" @selected($evaluationStatus === 'needs_reply')>{{ __('Needs reply') }}</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">{{ __('Update status') }}</button>
            </div>
        </form>
    </div>
</div>

@php
    $levelLabels = [1 => 'General User', 2 => 'Web Developer or Designer', 3 => 'Teacher or Instructor'];
    $sectionLabels = ['1' => 'Content', '2' => 'Design', '3' => 'Functionality'];
    $sections = $evaluation->evaluation_sections;
    if (is_string($sections)) {
        $sections = json_decode($sections, true);
    }
    $selectedSections = array_map('strval', is_array($sections) ? $sections : []);
    $photoUrl = filled($evaluation->photo) ? asset('storage/'.$evaluation->photo) : null;
    $ratingFields = ['1' => 'content_rating', '2' => 'design_rating', '3' => 'functionality_rating'];
@endphp
<div class="card shadow-sm mb-4">
    <div class="card-header"><strong>{{ __('Visitor information') }}</strong></div>
    <div class="card-body">
        <div class="row g-4 align-items-start">
            <div class="col-12 col-lg-8">
                <dl class="row mb-3">
                    <dt class="col-sm-4">{{ __('Name') }}</dt><dd class="col-sm-8">{{ $evaluation->name ?? '—' }}</dd>
                    <dt class="col-sm-4">{{ __('Contact') }}</dt><dd class="col-sm-8 text-break">{{ filled($evaluation->contact_info) ? $evaluation->contact_info : '—' }}</dd>
                    <dt class="col-sm-4">{{ __('User level') }}</dt><dd class="col-sm-8">{{ __($levelLabels[$evaluation->user_level] ?? $evaluation->user_level) }}</dd>
                    <dt class="col-sm-4">{{ __('Selected sections') }}</dt>
                    <dd class="col-sm-8">
                        @forelse (array_intersect(array_keys($sectionLabels), $selectedSections) as $code)
                            <span class="badge text-bg-light border me-1 mb-1">{{ __($sectionLabels[$code]) }}</span>
                        @empty
                            —
                        @endforelse
                    </dd>
                    <dt class="col-sm-4">{{ __('Submitted at') }}</dt><dd class="col-sm-8">{{ $evaluation->created_at ?? '—' }}</dd>
                </dl>
                <h3 class="h6 fw-semibold">{{ __('Feedback') }}</h3>
                <div class="rounded border bg-body-tertiary p-3 text-break" style="white-space: pre-wrap">{{ filled($evaluation->feedback) ? $evaluation->feedback : '—' }}</div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="border rounded p-3 text-center">
                    <h3 class="h6 fw-semibold mb-3">{{ __('Submitted photo') }}</h3>
                    @if ($photoUrl)
                        <img src="{{ $photoUrl }}" alt="{{ __('Submitted visitor photo') }}" class="img-fluid rounded border" style="max-height: 320px; width: 100%; object-fit: contain;" loading="lazy">
                        <a href="{{ $photoUrl }}" class="btn btn-sm btn-outline-secondary mt-3" target="_blank" rel="noopener noreferrer">{{ __('View full size') }}</a>
                    @else
                        <div class="text-body-secondary py-4">{{ __('No photo submitted.') }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
<div class="card shadow-sm">
    <div class="card-header"><strong>{{ __('Section ratings') }}</strong></div>
    <div class="card-body">
        <div class="row g-3">
            @foreach ($ratingFields as $code => $field)
                @php
                    $selected = in_array((string) $code, $selectedSections, true);
                    $rating = $evaluation->{$field};
                    $valid = $selected && is_numeric($rating) && $rating >= 0 && $rating <= 100;
                @endphp
                <div class="col-12 col-md-4">
                    <div class="border rounded p-3 h-100">
                        <h3 class="h6 fw-semibold">{{ __($sectionLabels[$code]) }}</h3>
                        @if ($valid)
                            <div class="fs-3 fw-semibold text-primary mb-2">{{ $rating }} <span class="fs-6 text-body-secondary">/ 100</span></div>
                            <div class="progress" style="height: 8px" role="progressbar" aria-label="{{ __($sectionLabels[$code]) }} rating" aria-valuenow="{{ $rating }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: {{ (float) $rating }}%"></div>
                            </div>
                        @elseif ($selected)
                            <div class="text-body-secondary">{{ __('No valid rating') }}</div>
                        @else
                            <div class="text-body-secondary">{{ __('Not selected') }}</div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
