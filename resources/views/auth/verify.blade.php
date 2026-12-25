@extends('auth.layout')

@section('auth_content')

<h2>{{ __('Verify your email') }}</h2>

<div class="alert alert-success">
    {{ __('Your account has been created successfully.') }}
</div>

<p>
    {{ __('Your email address:') }}
    <strong>{{ $user->email }}</strong>
</p>

<p>
    {{ __('Your email address has not been verified yet.') }}
</p>

<form method="POST"
    action="{{ route('verification.verify') }}">

    @csrf

    <label for="code" class="form-label">
        {{ __('Enter verification code') }}
    </label>

    <input type="text"
        id="code"
        name="code"
        class="form-control mb-3"
        inputmode="numeric"
        autocomplete="one-time-code"
        pattern="[0-9]{6}"
        maxlength="6"
        required>

    <button type="submit" class="btn btn-primary">
        {{ __('Verify email') }}
    </button>

</form>

<hr>

<p>{{ __('Didn\'t receive the code?') }}</p>

<form method="POST"
    action="{{ route('verification.resend') }}"
    class="mb-3">

    @csrf

    <button type="submit" class="btn btn-outline-primary">
        {{ __('Resend code') }}
    </button>

</form>

<a href="{{ route('stud') }}"
    class="btn btn-secondary">
    {{ __('Back to Students') }}
</a>

@endsection