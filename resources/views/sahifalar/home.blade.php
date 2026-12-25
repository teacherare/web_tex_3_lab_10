@extends('shablon.layout')
@section('asosiy_qism')
<div class="home-page-content">
<div class="bg-light container shadow-lg px-4">
  <h2 class="text-info display-6 my-4">{{ __('Short Introduction') }}</h2>
  @if ($profile)
    @if (filled($profile->photo))
      <img src="{{ asset('storage/'.$profile->photo) }}" alt="{{ $profile->name }}" class="rounded shadow float-start me-4 mb-3 home_img" />
    @endif
    <div class="matn_soha">
      <p><b>{{ $profile->name }}</b>@if (filled($profile->translated('position'))) — {{ $profile->translated('position') }}@endif</p>
      @if (filled($profile->translated('short_intro')))
        <p style="white-space: pre-line">{{ $profile->translated('short_intro') }}</p>
      @endif

      @if (filled($profile->student_email) || filled($profile->research_email) || filled($profile->university_email))
        <p><b>{{ __('Email addresses:') }}</b><br />
          @if (filled($profile->student_email)) {{ __('For information exchange regarding students and the educational process:') }} <b>{{ $profile->student_email }}</b>;<br /> @endif
          @if (filled($profile->research_email)) {{ __('For contact regarding scientific research:') }} <b>{{ $profile->research_email }}</b>;<br /> @endif
          @if (filled($profile->university_email)) {{ __('University email address:') }} <b>{{ $profile->university_email }}</b><br /> @endif
        </p>
      @endif
    </div>
  @else
    <p>{{ __('No profile information is available yet.') }}</p>
  @endif
  <div class="clearfix"></div>
</div>
@if ($onlineBooks->isNotEmpty())
  @include('sahifalar.partials.online-books')
@endif
@if ($scientificMetrics->isNotEmpty())
  <section class="container py-5" aria-labelledby="scientific-metrics-title">
    <div class="text-center mb-4">
      <h2 id="scientific-metrics-title" class="display-6">{{ __('Scientific Metrics') }}</h2>
      <p class="text-body-secondary mb-0">{{ __('Verified statistics from the linked author profiles.') }}</p>
    </div>
    <div class="scientific-metrics-grid">
      @foreach ($scientificMetrics as $metric)
        @php
          $platformStyle = match ($metric->platform) {
            'scopus' => ['color' => '#f97316', 'label' => 'Scopus'],
            'google_scholar' => ['color' => '#2563eb', 'label' => 'Google Scholar'],
            default => ['color' => '#16a34a', 'label' => 'Web of Science'],
          };
          $chartId = 'scientific-metric-chart-'.$metric->platform;
          $profileIdentifier = is_string($metric->profile_url)
            ? \App\Models\ScientificMetric::profileIdentifier($metric->platform, $metric->profile_url)
            : null;
          $hasVerifiedMetrics = $metric->is_active
            && $profileIdentifier !== null
            && $metric->verified_profile_identifier === $profileIdentifier;
          $refreshStatus = match ($metric->refresh_status) {
            'queued' => __('Queued'),
            'processing' => __('Updating'),
            'succeeded' => __('Updated'),
            'failed' => __('Update failed'),
            default => __('Not yet updated'),
          };
        @endphp
        <article class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden">
          <div style="height: 5px; background-color: {{ $platformStyle['color'] }}"></div>
          <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
              <h3 class="h4 mb-0">{{ __($platformStyle['label']) }}</h3>
              <a href="{{ $metric->profile_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary">
                {{ __('Open author profile') }}
              </a>
            </div>
            <span class="badge {{ $metric->refresh_status === 'succeeded' ? 'text-bg-success' : ($metric->refresh_status === 'failed' ? 'text-bg-danger' : 'text-bg-secondary') }} mb-3">
              {{ $refreshStatus }}
            </span>
            <dl class="row mb-0">
              <dt class="col-8">{{ __('Publications') }}</dt>
              <dd class="col-4 text-end fw-semibold">{{ $hasVerifiedMetrics ? ($metric->documents_count ?? '—') : '—' }}</dd>
              <dt class="col-8">{{ $metric->platform === 'google_scholar' ? __('Citations (All)') : ($metric->platform === 'web_of_science' ? __('Sum of Times Cited') : __('Citations')) }}</dt>
              <dd class="col-4 text-end fw-semibold">{{ $hasVerifiedMetrics ? ($metric->citations_count ?? '—') : '—' }}</dd>
              <dt class="col-8">{{ __('h-index') }}</dt>
              <dd class="col-4 text-end fw-semibold">{{ $hasVerifiedMetrics ? ($metric->h_index ?? '—') : '—' }}</dd>
              <dt class="col-8">{{ __('i10-index') }}</dt>
              <dd class="col-4 text-end fw-semibold">{{ $hasVerifiedMetrics ? ($metric->i10_index ?? '—') : '—' }}</dd>
            </dl>
            @if ($scientificMetricCharts->has($metric->platform))
              <div class="mt-4">
                <canvas id="{{ $chartId }}" role="img" aria-label="{{ __('Yearly citations') }} — {{ __($platformStyle['label']) }}"></canvas>
              </div>
            @endif
            <p class="small text-body-secondary mt-3 mb-0">
              {{ __('Last updated:') }} {{ $metric->last_successful_at?->format('Y-m-d') ?? '—' }}
            </p>
            @unless ($hasVerifiedMetrics)
              <p class="small text-body-secondary mt-2 mb-0">{{ __('Verified metrics are not available yet.') }}</p>
            @endunless
          </div>
        </article>
      @endforeach
    </div>
  </section>
  @if ($scientificMetricCharts->isNotEmpty())
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
      const scientificMetricCharts = {{ \Illuminate\Support\Js::from($scientificMetricCharts) }};
      const citationLabel = {{ \Illuminate\Support\Js::from(__('Citations')) }};
      const chartColors = {
        scopus: '#f97316',
        google_scholar: '#2563eb',
        web_of_science: '#16a34a',
      };

      Object.entries(scientificMetricCharts).forEach(([platform, data]) => {
        const canvas = document.getElementById(`scientific-metric-chart-${platform}`);

        if (!canvas) {
          return;
        }

        new Chart(canvas, {
          type: 'bar',
          data: {
            labels: data.years,
            datasets: [{
              label: citationLabel,
              data: data.citations,
              borderColor: chartColors[platform],
              backgroundColor: chartColors[platform] + 'CC',
              borderWidth: 1,
            }],
          },
          options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
              legend: { display: false },
            },
            scales: {
              y: { beginAtZero: true, ticks: { precision: 0 } },
            },
          },
        });
      });
    </script>
  @endif
@endif
</div>
@endsection
