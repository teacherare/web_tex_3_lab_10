@extends('admin.layouts.app')
@section('title', __('Add Other content'))
@section('content')
<div class="mb-4"><h2 class="h3 mb-1">{{ __('Add Other content') }}</h2><p class="text-body-secondary mb-0">{{ __('Enter the new record details.') }}</p></div>
<form action="{{ url('/admin/others') }}" method="POST" enctype="multipart/form-data" class="card shadow-sm">
    @csrf
    <div class="card-body">@include('admin.others._form')</div>
    <div class="card-footer d-flex justify-content-between"><a href="{{ url('/admin/others') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a><button type="submit" class="btn btn-primary">{{ __('Save') }}</button></div>
</form>
@endsection
