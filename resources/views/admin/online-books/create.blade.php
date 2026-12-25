@extends('admin.layouts.app')
@section('title', __('Add book'))
@section('content')
<h2 class="h3 mb-4">{{ __('Add book') }}</h2>
@include('admin.online-books._form')
@endsection
