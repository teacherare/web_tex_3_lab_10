@extends('admin.layouts.app')
@section('title', __('Dashboard'))
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="h3 mb-1">{{ __('Dashboard') }}</h2>
        <p class="text-body-secondary mb-0">{{ __('Manage portfolio content and visitor submissions.') }}</p>
    </div>
</div>

<div class="row g-3 mb-4">
    @php
        $cards = [
            ['Education', $educationCount ?? 0, '/admin/education'],
            ['Experience', $experienceCount ?? 0, '/admin/experience'],
            ['Publications', $publicationCount ?? 0, '/admin/publications'],
            ['Teaching', $teachingCount ?? 0, '/admin/teaching'],
            ['Students', $studentCount ?? 0, '/admin/students'],
            ['Others', $otherCount ?? 0, '/admin/others'],
            ['Messages', $messageCount ?? 0, '/admin/messages'],
            ['Evaluations', $evaluationCount ?? 0, '/admin/evaluations'],
        ];
    @endphp
    @foreach ($cards as $card)
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h3 class="h6 card-title">{{ $card[0] }}</h3>
                    <p class="display-6 mb-3">{{ $card[1] }}</p>
                    <a href="{{ url($card[2]) }}" class="btn btn-sm btn-outline-primary">{{ __('Open') }}</a>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card shadow-sm">
    <div class="card-header">{{ __('Admin workflow') }}</div>
    <div class="card-body">
        <p class="mb-0">{{ __('Use the sections on the left to add, view, edit and delete portfolio data. Messages and website evaluations are created by public users and can be reviewed from the Connection section.') }}</p>
    </div>
</div>
@endsection
