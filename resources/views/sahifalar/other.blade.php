@extends('shablon.layout')
@section('asosiy_qism')
<div class="b-example-divider b-example-vr container">
  <br><br>
  @foreach ([
    'family' => ['oila', 'Family'],
    'achievement' => ['yutuqlar', 'Achievements'],
    'interest' => ['qiziqishlar', 'Interests'],
  ] as $category => [$anchor, $heading])
    <h2 class="text-info display-6 my-4" id="{{ $anchor }}">{{ __($heading) }}</h2>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3 mb-4">
      @forelse ($othersByCategory->get($category, collect()) as $item)
        <div class="col">
          <div class="card h-100 shadow-sm">
            @if (filled($item->image))
              <img src="{{ asset('storage/'.$item->image) }}" class="card-img-top" alt="{{ $item->translated('title') }}">
            @endif
            <div class="card-body">
              <h5 class="card-title">{{ $item->translated('title') }}</h5>
              @if ($item->event_date) <p class="text-muted">{{ $item->event_date->format('d.m.Y') }}</p> @endif
              @if (filled($item->translated('description'))) <p class="card-text" style="white-space: pre-line">{{ $item->translated('description') }}</p> @endif
            </div>
          </div>
        </div>
      @empty
        <div class="col"><p>{{ __('No information is available yet.') }}</p></div>
      @endforelse
    </div>
  @endforeach
  <br><br>
</div>
@endsection
