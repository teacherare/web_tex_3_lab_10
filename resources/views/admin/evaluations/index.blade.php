@extends('admin.layouts.app')
@section('title', __('Website Evaluations'))
@section('content')

<div class="mb-3">
    <h2 class="h3 mb-1">{{ __('Website Evaluations') }}</h2>
    <p class="text-body-secondary mb-0">{{ __('Review, group and manage visitor feedback and website ratings.') }}</p>
</div>

{{-- General statistics: independent of the filters in the list below. --}}
@php
    $ratingSections = ['content' => 'Content', 'design' => 'Design', 'functionality' => 'Functionality'];
    $totalSubmissions = (int) ($statistics->total ?? 0);
    $totalSelections = 0;
    foreach ($ratingSections as $key => $label) {
        $totalSelections += (int) ($statistics->{$key.'_selected'} ?? 0);
    }
    $formatAverage = fn ($value) => $value === null ? '—' : number_format((float) $value, 1);
    $formatPercent = fn ($count, $total) => $total > 0 ? round(100 * $count / $total, 1) : 0;
@endphp

<div class="card shadow-sm mb-4">
    <div class="card-header bg-body-tertiary d-flex flex-wrap align-items-center justify-content-between gap-2">
        <strong>{{ __('Evaluation statistics') }}</strong>
        <span class="small text-body-secondary">{{ __('All submissions · independent of list filters') }}</span>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="border rounded bg-body-tertiary p-3 h-100">
                    <div class="small text-body-secondary">{{ __('Total submissions') }}</div>
                    <div class="fs-3 fw-semibold">{{ number_format($totalSubmissions) }}</div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="border rounded bg-body-tertiary p-3 h-100">
                    <div class="small text-body-secondary">{{ __('Total section selections') }}</div>
                    <div class="fs-3 fw-semibold">{{ number_format($totalSelections) }}</div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="border rounded bg-body-tertiary p-3 h-100">
                    <div class="small text-body-secondary">{{ __('Average sections per submission') }}</div>
                    <div class="fs-3 fw-semibold">{{ $totalSubmissions ? number_format($totalSelections / $totalSubmissions, 2) : '—' }} <span class="fs-6 text-body-secondary">/ 3</span></div>
                </div>
            </div>
        </div>
        <h3 class="h5 mb-3">{{ __('Ratings by section') }}</h3>
        <div class="row g-3">
            @foreach ($ratingSections as $key => $label)
                @php
                    $selected = (int) ($statistics->{$key.'_selected'} ?? 0);
                    $rated = (int) ($statistics->{$key.'_rated'} ?? 0);
                    $avg = $statistics->{$key.'_avg'};
                    $min = $statistics->{$key.'_min'};
                    $max = $statistics->{$key.'_max'};
                    $percent = $formatPercent($selected, $totalSubmissions);
                @endphp
                <div class="col-12 col-lg-4">
                    <div class="border rounded p-3 h-100">
                        <h4 class="h6 fw-semibold">{{ __($label) }}</h4>
                        <div class="fs-2 fw-semibold text-primary">{{ $formatAverage($avg) }} <span class="fs-6 text-body-secondary">/ 100</span></div>
                        <div class="small text-body-secondary mb-2">{{ __('Average rating') }}</div>
                        @if ($avg !== null)
                            <div class="progress mb-3" style="height: 8px" role="progressbar" aria-label="{{ __($label) }} average rating" aria-valuenow="{{ $avg }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: {{ (float) $avg }}%"></div>
                            </div>
                        @else
                            <div class="small text-body-secondary mb-3">{{ __('No valid ratings yet.') }}</div>
                        @endif
                        <dl class="row small mb-0">
                            <dt class="col-7 fw-normal text-body-secondary">{{ __('Selected section') }}</dt><dd class="col-5 text-end fw-semibold">{{ $selected }}</dd>
                            <dt class="col-7 fw-normal text-body-secondary">{{ __('Participation') }}</dt><dd class="col-5 text-end">{{ $totalSubmissions ? $percent.'%' : '—' }}</dd>
                            <dt class="col-7 fw-normal text-body-secondary">{{ __('Valid ratings') }}</dt><dd class="col-5 text-end">{{ $rated }}</dd>
                            <dt class="col-7 fw-normal text-body-secondary">{{ __('Minimum') }}</dt><dd class="col-5 text-end">{{ $min ?? '—' }}</dd>
                            <dt class="col-7 fw-normal text-body-secondary">{{ __('Maximum') }}</dt><dd class="col-5 text-end mb-0">{{ $max ?? '—' }}</dd>
                        </dl>
                        @if ($selected > $rated)
                            <p class="small text-warning-emphasis mb-0 mt-2">{{ $selected - $rated }} {{ __('selected rating(s) are outside the valid range or missing.') }}</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <p class="small text-body-secondary mt-3 mb-0">{{ __('Only sections explicitly selected by a respondent contribute to their statistics. A selected score of zero is valid. Counts refer to submissions, not verified unique people.') }}</p>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-body-tertiary"><strong>{{ __('Statistics by user level') }}</strong></div>
    <div class="card-body">
        @php
            $statisticsLevels = $levelLabels;
            foreach ($levelStatistics as $levelKey => $row) {
                if (!array_key_exists($levelKey, $statisticsLevels)) {
                    $statisticsLevels[$levelKey] = 'Other level ('.$levelKey.')';
                }
            }
        @endphp
        <div class="row g-3 mb-3">
            @foreach ($statisticsLevels as $levelKey => $label)
                @php
                    $count = (int) ($levelStatistics->get($levelKey)?->total ?? 0);
                    $share = $formatPercent($count, $totalSubmissions);
                @endphp
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="border rounded p-3 h-100">
                        <div class="small fw-semibold mb-2">{{ __($label) }}</div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fs-4 fw-semibold">{{ $count }}</span>
                            <span class="text-body-secondary small">{{ $totalSubmissions ? $share.'%' : '—' }}</span>
                        </div>
                        <div class="progress" style="height: 8px" role="progressbar" aria-label="{{ __($label) }} share" aria-valuenow="{{ $share }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar bg-info" style="width: {{ $share }}%"></div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th rowspan="2" scope="col">{{ __('User level') }}</th>
                        <th rowspan="2" scope="col" class="text-center">{{ __('Submissions') }}</th>
                        @foreach ($ratingSections as $label)
                            <th colspan="2" scope="colgroup" class="text-center">{{ __($label) }}</th>
                        @endforeach
                    </tr>
                    <tr>
                        @foreach ($ratingSections as $label)
                            <th scope="col" class="text-center small">{{ __('Selected') }}</th>
                            <th scope="col" class="text-center small">{{ __('Avg / 100') }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($statisticsLevels as $levelKey => $label)
                        @php $row = $levelStatistics->get($levelKey); @endphp
                        <tr>
                            <th scope="row" class="fw-normal">{{ __($label) }}</th>
                            <td class="text-center">{{ $row?->total ?? 0 }}</td>
                            @foreach ($ratingSections as $key => $sectionLabel)
                                <td class="text-center">{{ $row?->{$key.'_selected'} ?? 0 }}</td>
                                <td class="text-center">{{ $formatAverage($row?->{$key.'_avg'}) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="small text-body-secondary mt-2 mb-0">{{ __('The average in each cell uses only valid ratings for that section within the corresponding user level. A dash means there are no valid ratings.') }}</p>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.evaluations.index', array_merge(request()->only(['q', 'user_level', 'section']), ['status' => 'all'])) }}" class="btn {{ $activeStatus === 'all' ? 'btn-primary' : 'btn-outline-primary' }}">{{ __('All') }} <span class="badge text-bg-light">{{ $statusCounts->sum() }}</span></a>
            @foreach($statusLabels as $statusKey => $statusLabel)
                <a href="{{ route('admin.evaluations.index', array_merge(request()->only(['q', 'user_level', 'section']), ['status' => $statusKey])) }}" class="btn {{ $activeStatus === $statusKey ? 'btn-primary' : 'btn-outline-primary' }}">
                    {{ __($statusLabel) }}
                    <span class="badge text-bg-light">{{ $statusCounts[$statusKey] ?? 0 }}</span>
                </a>
            @endforeach
        </div>
    </div>
</div>


<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.evaluations.index') }}" class="row g-2 align-items-end">
            <input type="hidden" name="status" value="{{ $activeStatus }}">
            <div class="col-md">
                <label for="q" class="form-label">{{ __('Search') }}</label>
                <input id="q" type="search" name="q" value="{{ $q }}" maxlength="150" class="form-control" placeholder="{{ __('Name, contact or feedback') }}">
            </div>
            <div class="col-md-3">
                <label for="user_level" class="form-label">{{ __('User level') }}</label>
                <select id="user_level" name="user_level" class="form-select">
                    <option value="">{{ __('All levels') }}</option>
                    @foreach($levelLabels as $key => $label)
                        <option value="{{ $key }}" @selected((string) $userLevel === (string) $key)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="section" class="form-label">{{ __('Evaluation section') }}</label>
                <select id="section" name="section" class="form-select">
                    <option value="">{{ __('All sections') }}</option>
                    @foreach($sectionLabels as $key => $label)
                        <option value="{{ $key }}" @selected((string) $section === (string) $key)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-auto">
                <button type="submit" class="btn btn-primary">{{ __('Search') }}</button>
                <a href="{{ route('admin.evaluations.index', ['status' => $activeStatus]) }}" class="btn btn-outline-secondary">{{ __('Reset') }}</a>
            </div>
        </form>
        <p class="text-body-secondary mt-2 mb-0">{{ $evaluations->total() }} {{ __('matching records. Statistics and status counts above refer to all records. A dash in the ratings columns indicates an unselected section or invalid/missing rating.') }}</p>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>#</th><th>{{ __('Status') }}</th><th>{{ __('Name') }}</th><th>{{ __('User level') }}</th><th>{{ __('Content') }}</th><th>{{ __('Design') }}</th><th>{{ __('Functionality') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
                <tbody>
                @forelse ($evaluations as $evaluation)
                    @php
                        $evaluationStatus = $evaluation->status ?? 'new';
                        $sections = $evaluation->evaluation_sections;
                        if (is_string($sections)) {
                            $sections = json_decode($sections, true);
                        }
                        $selectedSections = array_map('strval', is_array($sections) ? $sections : []);
                    @endphp
                    <tr>
                        <td>{{ $evaluations->firstItem() + $loop->index }}</td>
                        <td>
                            @if($evaluationStatus === 'new')
                                <span class="badge text-bg-primary">{{ __('New') }}</span>
                            @elseif($evaluationStatus === 'read')
                                <span class="badge text-bg-secondary">{{ __('Read') }}</span>
                            @else
                                <span class="badge text-bg-warning">{{ __('Needs reply') }}</span>
                            @endif
                        </td>
                        <td>{{ $evaluation->name }}</td>
                        <td>{{ __($levelLabels[$evaluation->user_level] ?? $evaluation->user_level) }}</td>
                        <td>{{ in_array('1', $selectedSections, true) && is_numeric($evaluation->content_rating) && $evaluation->content_rating >= 0 && $evaluation->content_rating <= 100 ? $evaluation->content_rating : '—' }}</td>
                        <td>{{ in_array('2', $selectedSections, true) && is_numeric($evaluation->design_rating) && $evaluation->design_rating >= 0 && $evaluation->design_rating <= 100 ? $evaluation->design_rating : '—' }}</td>
                        <td>{{ in_array('3', $selectedSections, true) && is_numeric($evaluation->functionality_rating) && $evaluation->functionality_rating >= 0 && $evaluation->functionality_rating <= 100 ? $evaluation->functionality_rating : '—' }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ url('/admin/evaluations/'.$evaluation->id) }}" class="btn btn-sm btn-outline-primary">{{ __('View') }}</a>
                            <form action="{{ url('/admin/evaluations/'.$evaluation->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" onclick="return confirm(this.dataset.confirm)" data-confirm="{{ __('Delete this evaluation?') }}">{{ __('Delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-body-secondary py-4">{{ __('No evaluations found in this group.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="mt-3">
    {{ $evaluations->links('pagination::bootstrap-5') }}
</div>
@endsection
