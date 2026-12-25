@extends('shablon.layout')
@section('asosiy_qism')
<div class="b-example-divider b-example-vr container">
  <br><br>
  @foreach ([
    'asosiy_2' => ['The main subjects I teach', $mainTeachings],
    'qoshimcha_2' => ['Additional subjects', $additionalTeachings],
  ] as $anchor => [$heading, $subjects])
    <h2 class="text-center" id="{{ $anchor }}">{{ __($heading) }}</h2>
    <ul class="list-group mb-4">
      @forelse ($subjects as $subject)
        <li class="list-group-item">
          <details>
            <summary class="fw-bold">{{ $subject->translated('subject_name') }}</summary>
            <div class="mt-3">
              @if (filled($subject->card_image))
                <img src="{{ asset('storage/'.$subject->card_image) }}" class="rounded img-fluid mb-3" style="max-height: 200px" alt="{{ $subject->translated('subject_name') }}">
              @endif
              @if (filled($subject->translated('short_description'))) <p>{{ $subject->translated('short_description') }}</p> @endif
              @if (filled($subject->translated('full_description'))) <p style="white-space: pre-line">{{ $subject->translated('full_description') }}</p> @endif
              @foreach (['video_lessons' => 'Video lessons', 'additional_material_links' => 'Additional links / notes'] as $field => $label)
                @if (filled($subject->translated($field)))
                  <h5>{{ __($label) }}</h5>
                  <ul>
                    @foreach (preg_split('/\R/', $subject->translated($field)) as $line)
                      @php $line = trim($line); @endphp
                      @if (filled($line))
                        <li>
                          @if (filter_var($line, FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($line, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true))
                            <a href="{{ $line }}" target="_blank" rel="noopener noreferrer">{{ $line }}</a>
                          @else
                            {{ $line }}
                          @endif
                        </li>
                      @endif
                    @endforeach
                  </ul>
                @endif
              @endforeach
              @foreach (['textbook_files' => 'Textbooks', 'book_files' => 'Books', 'presentation_files' => 'Presentations', 'additional_files' => 'Additional materials'] as $field => $label)
                @if (!empty($subject->$field))
                  <h5>{{ __($label) }}</h5>
                  <ul>
                    @foreach ($subject->$field as $path)
                      <li><a href="{{ asset('storage/'.$path) }}" target="_blank" rel="noopener noreferrer">{{ __($label) }} {{ $loop->iteration }} ({{ strtoupper(pathinfo($path, PATHINFO_EXTENSION)) }})</a></li>
                    @endforeach
                  </ul>
                @endif
              @endforeach
            </div>
          </details>
        </li>
      @empty
        <li class="list-group-item">{{ __('No subjects are available yet.') }}</li>
      @endforelse
    </ul>
  @endforeach
  <br><br>
</div>
@endsection
