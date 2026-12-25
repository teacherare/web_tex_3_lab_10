@extends('admin.layouts.app')
@section('title', __('Edit Other content'))
@section('content')
<div class="mb-4"><h2 class="h3 mb-1">{{ __('Edit Other content') }}</h2><p class="text-body-secondary mb-0">{{ __('Update the selected record.') }}</p></div>
<form action="{{ url('/admin/others/'.($other->id ?? '')) }}" method="POST" enctype="multipart/form-data" class="card shadow-sm">
    @csrf
    @method('PUT')
    <div class="card-body">@include('admin.others._form')</div>
    <div class="card-footer d-flex justify-content-between"><a href="{{ url('/admin/others') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a><button type="submit" class="btn btn-primary">{{ __('Update') }}</button></div>
</form>
@endsection
