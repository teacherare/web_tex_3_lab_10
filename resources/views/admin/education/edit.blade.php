@extends('admin.layouts.app')
@section('title', __('Edit Education'))
@section('content')
<div class="mb-4"><h2 class="h3 mb-1">{{ __('Edit Education') }}</h2><p class="text-body-secondary mb-0">{{ __('Update the selected record.') }}</p></div>
<form action="{{ url('/admin/education/'.($education->id ?? '')) }}" method="POST" class="card shadow-sm">
    @csrf
    @method('PUT')
    <div class="card-body">@include('admin.education._form')</div>
    <div class="card-footer d-flex justify-content-between"><a href="{{ url('/admin/education') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a><button type="submit" class="btn btn-primary">{{ __('Update') }}</button></div>
</form>
@endsection
