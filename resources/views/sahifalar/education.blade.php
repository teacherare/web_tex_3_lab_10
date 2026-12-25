@extends('shablon.layout')
@section('asosiy_qism')
<div class="bg-light container shadow-lg px-4">
  <h2 class="text-info display-6 my-4">{{ __('portfolio.places_of_study') }}</h2>
  <img src="{{ asset('rasmlar/education.jpg') }}" alt="{{ __('portfolio.education_map') }}" usemap="#edu" class="img-thumbnail shadow  me-4 mb-3 d-block ms-auto me-auto">
  <map name="edu">
    <area shape="rect" coords="542 267 616 337" href="#maktab" title="{{ __('portfolio.map_school') }}">
    <area shape="rect" coords="474 267 528 337" href="#kollej" title="{{ __('portfolio.map_college') }}">
    <area shape="rect" coords="270 365 364 385" href="#bakalavr" title="{{ __('portfolio.map_samdu') }}">
    <area shape="rect" coords="168 319 246 346" href="#magistr" title="{{ __('portfolio.map_samdu') }}">
    <area shape="poly" coords="171 271 171 290 92 288 92 309 226 309 226 291 255 291 255 271" href="#phd" title="{{ __('portfolio.map_samdu') }}">
    <area shape="rect" coords="386 46 549 134" href="#phd" title="{{ __('portfolio.map_tiiame') }}">
    <area shape="circle" coords="466 257 10" href="#maktab" title="{{ __('portfolio.map_school') }}">
    <area shape="circle" coords="458 258 10" href="#kollej" title="{{ __('portfolio.map_college') }}">
    <area shape="circle" coords="409 270 20" href="#bakalavr" title="{{ __('portfolio.map_samdu') }}">
    <area shape="circle" coords="484 193 20" href="#phd" title="{{ __('portfolio.map_tiiame') }}">
  </map>
  <div class="matn_soha">
    @php
      $anchors = [
          'school' => 'maktab',
          'college' => 'kollej',
          'bachelor' => 'bakalavr',
          "bachelor's degree" => 'bakalavr',
          'master' => 'magistr',
          "master's degree" => 'magistr',
          'phd' => 'phd',
      ];
      $labels = [
          'school' => __('portfolio.school'),
          'college' => __('portfolio.college'),
          'bachelor' => __('portfolio.bachelor_degree'),
          "bachelor's degree" => __('portfolio.bachelor_degree'),
          'master' => __('portfolio.master_degree'),
          "master's degree" => __('portfolio.master_degree'),
          'phd' => __('portfolio.phd'),
      ];
      $usedAnchors = [];
    @endphp

    @forelse ($educations as $education)
      @php
        $level = strtolower(trim($education->level));
        $anchor = $anchors[$level] ?? 'education-' . $education->id;
        if (isset($usedAnchors[$anchor])) {
            $anchor = 'education-' . $education->id;
        }
        $usedAnchors[$anchor] = true;
      @endphp
      <p id="{{ $anchor }}">
        <b>{{ $labels[$level] ?? $education->level }}.</b>
        {{ $education->translated('institution') }}
        @if (filled($education->translated('speciality') ))
          — {{ $education->translated('speciality') }}
        @endif
        ({{ $education->start_year }}–{{ $education->end_year ?? __('portfolio.present') }}).
        @if (filled($education->translated('description')))
          {{ $education->translated('description') }}
        @endif
      </p>
    @empty
      <p>{{ __('portfolio.education_empty') }}</p>
    @endforelse
  </div>
</div>
@endsection
