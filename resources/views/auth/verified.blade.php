@extends('auth.layout')

@section('auth_content')

<h2>{{ __('Email verified') }}</h2>

<div class="alert alert-success">
    {{ __('Your email address has been successfully verified.') }}
</div>

<a href="{{ route('student.login') }}"
   class="btn btn-success">
    {{ __('Sign in') }}
</a>
<a href="{{ route('stud') }}"
   class="btn btn-primary">
    {{ __('Back to Students') }}
</a>


@endsection