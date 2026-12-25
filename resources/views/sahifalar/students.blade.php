@extends('shablon.layout')
@section('asosiy_qism')
<div class="bg-light container shadow-lg px-4">
  <h2 class="text-info display-6 my-4">{{ __('My Students') }}</h2>
  <div class="toast show matn_soha">
    <div class="toast-header">
      <strong>
        {{ __('This page provides brief information about students whom I taught during their bachelor\'s, master\'s, or pre-university (applicant) periods and who, either formally or informally, have maintained a mentor-mentee relationship with me.') }}
      </strong>
      <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
    </div>
    <div class="toast-body">
      <p>{{ __('A request to students: The information presented on this page is based on the data currently available to me. If there are any inaccuracies in your information, or if your details have not been included at all, please send the correct information (your full name, your photo — preferably both from your study period and your current one, when and where I supervised or assisted you, and information about your current occupation). You may submit your details using the form at the bottom of this page, through the form on the “Contact” page, or via Telegram or email. By doing so, you will help improve and enrich the content of our website.') }}
      </p>
    </div>
  </div>

  @php
    $sections = [
        'bachelor' => ['title' => 'Bachelor', 'anchor' => 'bakalavr_1'],
        'master' => ['title' => 'Master', 'anchor' => 'magistr_1'],
        'other' => ['title' => 'Others', 'anchor' => 'boshqa'],
    ];
  @endphp

  @foreach ($sections as $category => $section)
    <section id="{{ $section['anchor'] }}" class="py-3">
      <h3 class="text-info h4 mb-3">{{ __($section['title']) }}</h3>

      <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3 my-2">
        @forelse ($studentsByCategory[$category] as $student)
          <div class="col">
            <div class="card h-100">
              <img class="card-img-top"
                   src="{{ $student->card_photo
                       ? route('student.photo', [$student, 'card_photo'])
                       : asset('rasmlar/shogirdlar/odam.png') }}"
                   alt="{{ $student->name }}" loading="lazy">
              <div class="card-body">
                <h4 class="card-title">{{ $student->name }}</h4>
                <p class="card-text small" style="white-space: pre-line; overflow-wrap: anywhere;">{{ $student->translated('short_description') }}</p>
                <button type="button" class="btn btn-primary"
                        data-bs-toggle="modal"
                        data-bs-target="#student-profile-{{ $student->id }}">
                  {{ __('See Profile') }}
                </button>
              </div>
            </div>
          </div>
        @empty
          <div class="col-12 w-100">
            <p class="text-muted mb-0">{{ __('No student information available on this page.') }}</p>
          </div>
        @endforelse
      </div>

      @foreach ($studentsByCategory[$category] as $student)
        <div class="modal" id="student-profile-{{ $student->id }}"
             tabindex="-1" aria-labelledby="student-title-{{ $student->id }}"
             aria-hidden="true">
          <div class="modal-dialog modal-lg">
            <div class="modal-content">
              <div class="modal-header">
                <h4 class="modal-title" id="student-title-{{ $student->id }}">{{ $student->name }}</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal"
                        aria-label="{{ __('Close') }}"></button>
              </div>
              <div class="modal-body matn_soha clearfix">
                @if ($student->profile_photo || $student->card_photo)
                  <div class="col-12 col-sm-6 col-md-3">
                    <img src="{{ route('student.photo', [
                        $student, $student->profile_photo ? 'profile_photo' : 'card_photo'
                    ]) }}" class="float-start img-thumbnail m-2"
                         alt="{{ $student->name }}" loading="lazy">
                  </div>
                @endif
                <div style="white-space: pre-line; overflow-wrap: anywhere;">{{ $student->translated('profile_description') ?: ($student->translated('short_description') ?: __('No additional profile information available.')) }}</div>
              </div>
            </div>
          </div>
        </div>
      @endforeach

      @if ($studentsByCategory[$category]->hasPages())
        <div class="d-flex justify-content-center mt-3">
          {{ $studentsByCategory[$category]->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
      @endif
    </section>
  @endforeach

  @include('sahifalar._student_submission')
</div>
@endsection
