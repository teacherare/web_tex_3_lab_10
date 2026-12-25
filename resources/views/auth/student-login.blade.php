@extends('auth.layout')

@section('auth_content')

<h2 class="mb-4">{{ __('Student sign in') }}</h2>

<form method="POST"
      action="{{ route('student.login.store') }}">

    @csrf

    <label for="username" class="form-label">
        {{ __('Username') }}
    </label>

    <input type="text" id="username" name="username"
           class="form-control mb-3"
           value="{{ old('username') }}"
           autocomplete="username" required>

    <label for="password" class="form-label">
        {{ __('Password') }}
    </label>

    <input type="password" id="password" name="password"
           class="form-control mb-3"
           autocomplete="current-password" required>

    <button type="submit" class="btn btn-primary">
        {{ __('Sign in') }}
    </button>

    <a href="{{ route('stud') }}"
       class="btn btn-secondary">
        {{ __('Back') }}
    </a>

</form>

<hr>

<a href="{{ route('password.request') }}">
    {{ __('Forgot password?') }}
</a>

<p class="mt-3">
    {{ __('Don\'t have an account?') }}

    <a href="{{ route('register') }}">
        {{ __('Register') }}
    </a>
</p>

@endsection