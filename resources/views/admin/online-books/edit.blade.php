@extends('admin.layouts.app')
@section('title', __('Edit book'))
@section('content')
<h2 class="h3 mb-4">{{ __('Edit book') }}</h2>
@include('admin.online-books._form')
@endsection
