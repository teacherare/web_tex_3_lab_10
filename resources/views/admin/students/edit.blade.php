@extends('admin.layouts.app')
@section('title', __('Edit Student'))
@section('content')
<div class="mb-4"><h2 class="h3 mb-1">{{ __('Edit Student') }}</h2><p class="text-body-secondary mb-0">{{ __('Update the selected record.') }}</p></div>
<form action="{{ url('/admin/students/'.($student->id ?? '')) }}" method="POST" enctype="multipart/form-data" class="card shadow-sm">
    @csrf
    @method('PUT')
    <div class="card-body">@include('admin.students._form')</div>
    <div class="card-footer d-flex justify-content-between"><a href="{{ url('/admin/students') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a><button type="submit" class="btn btn-primary">{{ __('Update') }}</button></div>
</form>
@endsection
