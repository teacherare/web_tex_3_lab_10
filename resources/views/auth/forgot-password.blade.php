@extends('auth.layout')

@section('auth_content')

<h2>{{ __('Forgot password?') }}</h2>

<p>
    {{ __('Enter your email address to receive a password reset link.') }}
</p>

<form method="POST"
      action="{{ route('password.email') }}">

    @csrf

    <label for="email" class="form-label">
        {{ __('Email') }}
    </label>

    <input type="email" id="email" name="email"
           class="form-control mb-3"
           value="{{ old('email') }}"
           autocomplete="email" required>

    <button type="submit" class="btn btn-primary">
        {{ __('Send reset link') }}
    </button>

</form>

<hr>

<a href="{{ route('student.login') }}">
    {{ __('Student sign in') }}
</a>

<span class="mx-2">|</span>

<a href="{{ route('login') }}">
    {{ __('Administrator sign in') }}
</a>

@endsection