@extends('auth.layout')

@section('auth_content')

<h2>{{ __('Sign in') }}</h2>

<form method="POST" action="{{ route('login.store') }}">

    @csrf

    <label class="form-label" for="username">
        {{ __('Username') }}
    </label>

    <input id="username"
        name="username"
        class="form-control mb-3"
        value="{{ old('username') }}"
        autocomplete="username"
        required>

    <label class="form-label" for="password">
        {{ __('Password') }}
    </label>

    <input id="password"
        name="password"
        type="password"
        class="form-control mb-3"
        autocomplete="current-password"
        required>

    <button type="submit" class="btn btn-primary">
        {{ __('Sign in') }}
    </button>
    <div class="mt-3">
        <a href="{{ route('password.request') }}">
            {{ __('Forgot password?') }}
        </a>
    </div>
</form>

@endsection