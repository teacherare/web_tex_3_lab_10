@extends('shablon.layout')
@section('asosiy_qism')
<div class="bg-light container shadow-lg px-4">
  <h2 class="text-info display-6 my-4">{{ __('Scientific and Methodological Publications') }}</h2>
  <div class="matn_soha">
    <ul class="nav nav-tabs justify-content-center">
      @foreach ($tabs as $key => $config)
        <li class="nav-item">
          <a class="nav-link {{ $tab === $key ? 'active' : '' }}"
             href="{{ route('pub', ['tab' => $key, 'q' => $q, 'year' => $year]) }}#{{ $key }}"
             @if ($tab === $key) aria-current="page" @endif>{{ __($config[0]) }}</a>
        </li>
      @endforeach
    </ul>

    <div class="tab-content bg-white">
      <div id="{{ $tab }}" class="container tab-pane active"><br>
        <h5>{{ __($tabs[$tab][0]) }}</h5>
        <form action="{{ route('pub') }}#{{ $tab }}" method="GET" class="row g-2 mb-3 align-items-end">
          <input type="hidden" name="tab" value="{{ $tab }}">
          <div class="col-md-6">
            <label for="pub-q" class="form-label">{{ __('Search') }}</label>
            <input id="pub-q" class="form-control" type="search" name="q"
                   value="{{ $q }}" maxlength="150" placeholder="{{ __('Title, authors or source') }}">
          </div>
          <div class="col-md-3">
            <label for="pub-year" class="form-label">{{ __('Year') }}</label>
            <select id="pub-year" name="year" class="form-select">
              <option value="">{{ __('All years') }}</option>
              @foreach ($years as $item)
                <option value="{{ $item }}" @selected((string) $item === (string) $year)>{{ $item }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-primary" type="submit">{{ __('Search') }}</button>
            <a class="btn btn-outline-secondary" href="{{ route('pub', ['tab' => $tab]) }}#{{ $tab }}">{{ __('Reset') }}</a>
          </div>
        </form>
        @if ($publications->count())
          <ol start="{{ $publications->firstItem() }}">
            @foreach ($publications as $publication)
              @php
                // Remove a list number copied with the citation.
                $citation = preg_replace('/^\s*(?:\d+[.)]\s+|\[\d+\]\s*)/u', '', trim((string) $publication->citation));
                // Remove an existing DOI label from the DOI field.
                $doi = preg_replace('~^(?:(?:doi\s*:\s*)|(?:https?://(?:dx\.)?doi\.org/))+~i', '', trim((string) $publication->doi));
                $doi = trim($doi);
              @endphp
              <li class="mb-3" value="{{ $publications->firstItem() + $loop->index }}">
                @if (filled($citation))
                  {{ $citation }}
                @else
                  @if (filled($publication->authors)) {{ $publication->authors }}. @endif
                  {{ $publication->title }}.
                  @if (filled($publication->source)) {{ $publication->source }}. @endif
                  @if ($publication->year) {{ $publication->year }}. @endif
                  @if (filled($publication->pages)) {{ __('pp.') }} {{ $publication->pages }}. @endif
                @endif
                @if (filled($doi) && stripos($citation, $doi) === false)
                  <span>DOI: {{ $doi }}</span>
                @endif
                @if (filled($publication->indexed_database))
                  <span>({{ $publication->indexed_database }})</span>
                @endif
                @if (app()->isLocale('uz') && filled(data_get($publication->translations, 'uz.title')))
                  <div class="small mt-1">{{ __('Translated title') }}: {{ $publication->translated('title') }}</div>
                @endif
              </li>
            @endforeach
          </ol>
        @else
          <p class="text-secondary">{{ __('No publications found.') }}</p>
        @endif
        {{ $publications->links('pagination::bootstrap-5') }}
      </div>
    </div>
  </div>
</div>
@endsection