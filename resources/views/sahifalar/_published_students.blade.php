@if ($submittedStudents->isNotEmpty())
<section class="container py-4">
    <h2 class="h4 mb-3">{{ __('Published student information') }}</h2>
    <div class="row g-3">
        @foreach ($submittedStudents as $student)
            <div class="col-md-6 col-lg-4">
                <article class="card h-100 shadow-sm">
                    @if ($student->card_photo)
                        <img src="{{ route('student.photo', [$student, 'card_photo']) }}"
                             class="card-img-top" alt="{{ $student->name }}"
                             style="height: 220px; object-fit: contain; background: #f8f9fa" loading="lazy">
                    @endif
                    <div class="card-body">
                        <h3 class="h5">{{ $student->name }}</h3>
                        <p class="text-body-secondary small">{{ __(ucfirst($student->category)) }}</p>
                        <p style="white-space: pre-wrap; overflow-wrap: anywhere">{{ $student->translated('short_description') }}</p>
                        @if ($student->translated('profile_description') || $student->profile_photo)
                            <details>
                                <summary>{{ __('More information') }}</summary>
                                @if ($student->profile_photo)
                                    <img class="img-fluid rounded my-2" alt="{{ $student->name }}"
                                         src="{{ route('student.photo', [$student, 'profile_photo']) }}" loading="lazy">
                                @endif
                                <p class="mt-2" style="white-space: pre-wrap; overflow-wrap: anywhere">{{ $student->translated('profile_description') }}</p>
                            </details>
                        @endif
                    </div>
                </article>
            </div>
        @endforeach
    </div>
</section>
@endif
