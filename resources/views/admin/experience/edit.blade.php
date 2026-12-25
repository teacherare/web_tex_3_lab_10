@extends('admin.layouts.app')
@section('title', __('Edit Experience'))
@section('content')
<div class="mb-4"><h2 class="h3 mb-1">{{ __('Edit Experience') }}</h2><p class="text-body-secondary mb-0">{{ __('Update the selected record.') }}</p></div>
<form action="{{ url('/admin/experience/'.($experience->id ?? '')) }}" method="POST" class="card shadow-sm">
    @csrf
    @method('PUT')
    <div class="card-body">@include('admin.experience._form')</div>
    <div class="card-footer d-flex justify-content-between"><a href="{{ url('/admin/experience') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a><button type="submit" class="btn btn-primary">{{ __('Update') }}</button></div>
</form>
@endsection
