@extends('admin.layouts.app')
@section('title', __('Scientific Metrics'))
@section('content')
    <div class="mb-4">
        <h2 class="h3 mb-1">{{ __('Scientific Metrics') }}</h2>
        <p class="text-body-secondary mb-0">{{ __('Manage author profile links and automatic metric updates.') }}</p>
    </div>

    <form action="{{ route('admin.scientific-metrics.update') }}" method="POST" class="card shadow-sm">
        @csrf
        @method('PUT')
        <div class="card-body">
            <div class="row g-4">
        @foreach ($platforms as $platform)
            @php($metric = $metrics->get($platform['value']))
            <div class="col-12 col-xl-4">
                <section class="border rounded-3 p-3 h-100 bg-body">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                        <h3 class="h5 mb-0">{{ __($platform['label']) }}</h3>
                        @php($status = $metric?->refresh_status ?? \App\Models\ScientificMetric::REFRESH_NOT_CONFIGURED)
                        <span class="badge {{ $status === \App\Models\ScientificMetric::REFRESH_SUCCEEDED ? 'text-bg-success' : ($status === \App\Models\ScientificMetric::REFRESH_FAILED ? 'text-bg-danger' : 'text-bg-secondary') }}">
                            {{ __(match ($status) {
                                'queued' => 'Queued',
                                'processing' => 'Updating',
                                'succeeded' => 'Updated',
                                'failed' => 'Update failed',
                                'not_checked' => 'Not yet updated',
                                default => 'Not configured',
                            }) }}
                        </span>
                    </div>
                    <label class="form-label" for="profile-{{ $platform['value'] }}">{{ __('Author profile URL') }}</label>
                    <input
                        id="profile-{{ $platform['value'] }}"
                        type="url"
                        name="profiles[{{ $platform['value'] }}]"
                        class="form-control @error('profiles.'.$platform['value']) is-invalid @enderror"
                        value="{{ old('profiles.'.$platform['value'], $metric?->profile_url) }}"
                        placeholder="{{ match ($platform['value']) {
                            'scopus' => 'https://www.scopus.com/authid/detail.uri?authorId=...',
                            'google_scholar' => 'https://scholar.google.com/citations?user=...',
                            default => 'https://www.webofscience.com/wos/author/record/...',
                        } }}"
                        maxlength="2048"
                    >
                    @error('profiles.'.$platform['value'])
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <small class="form-text text-body-secondary d-block mt-2">
                        {{ __('Leave blank to hide this platform profile from the public page.') }}
                    </small>
                    @if ($metric?->last_successful_at)
                        <p class="small text-body-secondary mt-3 mb-1">
                            {{ __('Last successful update:') }} {{ $metric->last_successful_at->format('Y-m-d H:i') }}
                        </p>
                    @endif
                    @if (filled($metric?->last_error))
                        <p class="small text-danger mt-2 mb-0">{{ $metric->last_error }}</p>
                    @endif
                </section>
            </div>
        @endforeach
            </div>
        </div>
        <div class="card-footer bg-body d-flex justify-content-end">
            <button type="submit" class="btn btn-primary">{{ __('Save and update') }}</button>
        </div>
    </form>
@endsection
