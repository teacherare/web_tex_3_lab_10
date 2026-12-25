@extends('shablon.layout')
@section('asosiy_qism')
<div class="bg-light container shadow-lg px-4">
  <h2 class="text-info display-6 my-4">{{ __('Work Experience') }}</h2>
  <div class="matn_soha">
    <h3 id="asosiy_1">{{ __('Main Professional Activity') }}</h3>
    @forelse ($mainExperiences as $experience)
      <div class="bg-success p-3 text-light mb-2 kursor" data-bs-toggle="collapse" data-bs-target="#experience-{{ $experience->id }}" role="button" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="experience-{{ $experience->id }}">
        <b>{{ $experience->translated('position') }}</b>
        <span class="badge bg-info float-end p-2">{{ $experience->start_date?->locale(app()->getLocale())->translatedFormat('F Y') ?? '—' }} - {{ $experience->is_current ? __('Present') : ($experience->end_date?->locale(app()->getLocale())->translatedFormat('F Y') ?? '—') }}</span>
      </div>
      <div id="experience-{{ $experience->id }}" class="collapse {{ $loop->first ? 'show' : '' }}">
        <h5>{{ $experience->translated('organization') }}</h5>
        @if (filled($experience->translated('description')))
          <h6 class="mt-2 text-primary">{{ __('Main activities and responsibilities') }}</h6>
          <ul>
            @foreach (preg_split('/\R/', $experience->translated('description')) as $line)
              @if (filled($line)) <li>{{ $line }}</li> @endif
            @endforeach
          </ul>
        @endif
      </div>
    @empty
      <p>{{ __('No main professional activity is available yet.') }}</p>
    @endforelse

    <!--  Slaydlar -->
    <div class="row">
      <div class="col-12 col-md-6 mb-1">
        <!-- Asosiy ish Slayd -->
        <div id="m_work" class="carousel slide carousel-fade" data-bs-ride="carousel">
          <!-- Indicators/dots -->
          <div class="carousel-indicators">
            <button type="button" data-bs-target="#m_work" data-bs-slide-to="0" class="active"></button>
            <button type="button" data-bs-target="#m_work" data-bs-slide-to="1"></button>
            <button type="button" data-bs-target="#m_work" data-bs-slide-to="2"></button>
            <button type="button" data-bs-target="#m_work" data-bs-slide-to="3"></button>
            <button type="button" data-bs-target="#m_work" data-bs-slide-to="4"></button>
          </div>

          <!-- The slideshow/carousel -->
          <div class="carousel-inner">
            <div class="carousel-item active" data-bs-interval="500">
              <img src="../rasmlar/ish_tajriba/Fakultet jamoasi.jpg" class="d-block mx-auto w-100">
              <div class="carousel-caption">
                <h4>{{ __('Members of our faculty') }}</h4>
                <p>10.05.2023</p>
              </div>
            </div>
            <div class="carousel-item" data-bs-interval="1000">
              <img src="../rasmlar/ish_tajriba/KAFEDRA BAYRAM.jpg" class="d-block mx-auto w-100">
              <div class="carousel-caption">
                <h4> {{ __('Our department teachers are on holiday') }} </h4>
                <p>28.12.2022</p>
              </div>
            </div>
            <div class="carousel-item" data-bs-interval="1500">
              <img src="../rasmlar/ish_tajriba/KAFEDRA BMI HIMOYA_2023.jpg" class="d-block mx-auto w-100">
              <div class="carousel-caption">
                <h4>{{ __('Bachelors\' Thesises Defense') }}</h4>
                <p>17.06.2022</p>
              </div>
            </div>
            <div class="carousel-item" data-bs-interval="2000">
              <img src="../rasmlar/ish_tajriba/KAFEDRA.jpg" class="d-block mx-auto w-100">
              <div class="carousel-caption">
                <h4>{{ __('Department Meeting') }}</h4>
                <p>14.01.2025</p>
              </div>
            </div>
            <div class="carousel-item" data-bs-interval="2500">
              <img src="../rasmlar/ish_tajriba/mag himoya 2025.JPG" class="d-block mx-auto w-100">
              <div class="carousel-caption">
                <h3>{{ __('Defense of the Masters\' Thesises') }}</h3>
                <p>26.06.2025</p>
              </div>
            </div>
          </div>

          <!-- Left and right controls/icons -->
          <button class="carousel-control-prev" type="button" data-bs-target="#m_work" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
          </button>
          <button class="carousel-control-next" type="button" data-bs-target="#m_work" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
          </button>
        </div>
      </div>
      <div class="col-12 col-md-6 mb-1">
        <!-- Qo'shimcha ish Slayd -->
        <div id="e_work" class="carousel slide" data-bs-ride="carousel">
          <!-- Indicators/dots -->
          <div class="carousel-indicators">
            <button type="button" data-bs-target="#e_work" data-bs-slide-to="0" class="active"></button>
            <button type="button" data-bs-target="#e_work" data-bs-slide-to="1"></button>
            <button type="button" data-bs-target="#e_work" data-bs-slide-to="2"></button>
            <button type="button" data-bs-target="#e_work" data-bs-slide-to="3"></button>
            <button type="button" data-bs-target="#e_work" data-bs-slide-to="4"></button>
          </div>

          <!-- The slideshow/carousel -->
          <div class="carousel-inner">
            <div class="carousel-item active" data-bs-interval="500">
              <img src="../rasmlar/ish_tajriba/qushimcha/ICABICS FEVRAL.jpg" class="d-block mx-auto w-100">
              <div class="carousel-caption">
                <h4> ICABCS 2023 </h4>
                <p>24-25.02.2023</p>
              </div>
            </div>
            <div class="carousel-item" data-bs-interval="1000">
              <img src="../rasmlar/ish_tajriba/qushimcha/ICABICS FEVRAL_1.jpg" class="d-block mx-auto w-100">
              <div class="carousel-caption">
                <h4> ICAIIT-2023 </h4>
                <p>3-4.11.2023</p>
              </div>
            </div>
            <div class="carousel-item" data-bs-interval="1500">
              <img src="../rasmlar/ish_tajriba/qushimcha/VIT SPEAKER_1200.JPG" class="d-block mx-auto w-100">
              <div class="carousel-caption">
                <h4>VITTechLead 24</h4>
                <p>8-9.10.2024</p>
              </div>
            </div>
            <div class="carousel-item" data-bs-interval="2000">
              <img src="../rasmlar/ish_tajriba/qushimcha/VIT SPEAKER_400.JPG" class="d-block mx-auto w-100">
              <div class="carousel-caption">
                <h4>VITTechLead 24</h4>
                <p>8-9.10.2024</p>
              </div>
            </div>
            <div class="carousel-item" data-bs-interval="2500">
              <img src="../rasmlar/ish_tajriba/qushimcha/VIT interview.JPG" class="d-block mx-auto w-100">
              <div class="carousel-caption">
                <h4>VITTechLead 24</h4>
                <p>8-9.10.2024</p>
              </div>
            </div>
          </div>

          <!-- Left and right controls/icons -->
          <button class="carousel-control-prev" type="button" data-bs-target="#e_work" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
          </button>
          <button class="carousel-control-next" type="button" data-bs-target="#e_work" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
          </button>
        </div>
      </div>
    </div>

    <h3 class="mb-2" id="qoshimcha_1">
      {{ __('Additional Activities Performed in Parallel with Main Professional Responsibilities') }}
    </h3>
    @forelse ($additionalExperiences as $experience)
      <div class="bg-primary p-3 text-light mb-2 kursor" data-bs-toggle="collapse" data-bs-target="#experience-{{ $experience->id }}" role="button" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="experience-{{ $experience->id }}">
        <b>{{ $experience->translated('position') }}</b>
        <span class="badge bg-light text-dark float-end p-2">{{ $experience->start_date?->locale(app()->getLocale())->translatedFormat('F Y') ?? '—' }} - {{ $experience->is_current ? __('Present') : ($experience->end_date?->locale(app()->getLocale())->translatedFormat('F Y') ?? '—') }}</span>
      </div>
      <div id="experience-{{ $experience->id }}" class="collapse {{ $loop->first ? 'show' : '' }}">
        <h5 class="mt-2 text-primary">{{ $experience->translated('organization') }}</h5>
        @if (filled($experience->translated('description')))
          <p style="white-space: pre-line">{{ $experience->translated('description') }}</p>
        @endif
      </div>
    @empty
      <p>{{ __('No additional activities are available yet.') }}</p>
    @endforelse
  </div>
</div>
@endsection
