@extends('auth.layout')

@section('auth_content')

<h2 class="mb-4">{{ __('Register') }}</h2>

<form id="registerForm"
    method="POST"
    action="{{ route('register.store') }}">

    @csrf

    <label for="name" class="form-label">
        {{ __('First name') }}
    </label>

    <input type="text"
        id="name"
        name="name"
        class="form-control mb-3"
        value="{{ old('name') }}"
        maxlength="100"
        autocomplete="given-name"
        required>

    <label for="surname" class="form-label">
        {{ __('Last name') }}
    </label>

    <input type="text"
        id="surname"
        name="surname"
        class="form-control mb-3"
        value="{{ old('surname') }}"
        maxlength="100"
        autocomplete="family-name"
        required>

    <label for="username" class="form-label">
        {{ __('Username') }}
    </label>

    <input type="text"
        id="username"
        name="username"
        class="form-control"
        value="{{ old('username') }}"
        minlength="4"
        maxlength="50"
        pattern="[a-zA-Z0-9_\-]+"
        autocomplete="username"
        required>

    <div class="form-text mb-3">
        {{ __('At least 4 characters. Use letters, numbers, underscores or hyphens.') }}
    </div>

    <label for="email" class="form-label">
        {{ __('Email') }}
    </label>

    <input type="email"
        id="email"
        name="email"
        class="form-control mb-3"
        value="{{ old('email') }}"
        maxlength="255"
        autocomplete="email"
        required>

    {{-- Password --}}

    <label for="password" class="form-label">
        {{ __('Password') }}
    </label>

    <div class="input-group">

        <input type="password"
            id="password"
            name="password"
            class="form-control"
            minlength="6"
            maxlength="72"
            autocomplete="new-password"
            required>

        <button type="button"
            class="btn btn-outline-secondary toggle-password"
            data-target="password"
            aria-label="{{ __('Show password') }}"
            aria-pressed="false">

            <svg xmlns="http://www.w3.org/2000/svg"
                width="20"
                height="20"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round">

                <path d="M2 12s3.6-7 10-7 10 7 10 7
                         -3.6 7-10 7-10-7-10-7z" />

                <circle cx="12" cy="12" r="3" />

                <line class="eye-slash d-none"
                    x1="3" y1="3"
                    x2="21" y2="21" />

            </svg>

        </button>

    </div>

    <div id="passwordHelp" class="form-text mb-3">
        {{ __('Password must contain at least 6 characters.') }}
    </div>

    {{-- Confirm password --}}

    <label for="password_confirmation" class="form-label">
        {{ __('Confirm password') }}
    </label>

    <div class="input-group">

        <input type="password"
            id="password_confirmation"
            name="password_confirmation"
            class="form-control"
            minlength="6"
            maxlength="72"
            autocomplete="new-password"
            required>

        <button type="button"
            class="btn btn-outline-secondary toggle-password"
            data-target="password_confirmation"
            aria-label="{{ __('Show password') }}"
            aria-pressed="false">

            <svg xmlns="http://www.w3.org/2000/svg"
                width="20"
                height="20"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round">

                <path d="M2 12s3.6-7 10-7 10 7 10 7
                         -3.6 7-10 7-10-7-10-7z" />

                <circle cx="12" cy="12" r="3" />

                <line class="eye-slash d-none"
                    x1="3" y1="3"
                    x2="21" y2="21" />

            </svg>

        </button>

    </div>

    <div id="passwordMatch"
        class="form-text mb-3"
        aria-live="polite">
    </div>

    {{-- Terms of use --}}

    <details class="mb-3">

        <summary>{{ __('Terms of use') }}</summary>

        <p class="small mt-2">
            {{ __('By registering, you agree to provide accurate information, use this website responsibly and allow your registration data to be processed for account management.') }}
        </p>

    </details>

    <div class="form-check mb-3">

        <input type="checkbox"
            name="terms"
            value="1"
            id="terms"
            class="form-check-input"
            @checked(old('terms'))
            required>

        <label for="terms" class="form-check-label">
            {{ __('I agree to the terms of use.') }}
        </label>

    </div>

    <div id="formStatus"
        class="small text-muted mb-3"
        aria-live="polite">
    </div>

    <button type="submit"
        id="registerButton"
        class="btn btn-primary"
        disabled>
        {{ __('Register') }}
    </button>

    <a href="{{ route('stud') }}"
        class="btn btn-secondary">
        {{ __('Back') }}
    </a>

</form>

<script>
    (function() {

        const form = document.getElementById('registerForm');

        const password = document.getElementById('password');

        const confirmation =
            document.getElementById('password_confirmation');

        const terms = document.getElementById('terms');

        const registerButton =
            document.getElementById('registerButton');

        const passwordMatch =
            document.getElementById('passwordMatch');

        const passwordHelp =
            document.getElementById('passwordHelp');

        const formStatus =
            document.getElementById('formStatus');


        // Show or hide passwords

        form.querySelectorAll('.toggle-password')
            .forEach(function(button) {

                button.addEventListener('click', function() {

                    const field = document.getElementById(
                        button.dataset.target
                    );

                    const show = field.type === 'password';

                    field.type = show ? 'text' : 'password';

                    button.querySelector('.eye-slash')
                        .classList.toggle('d-none', !show);

                    button.setAttribute(
                        'aria-label',
                        show ? @json(__('Hide password')) : @json(__('Show password'))
                    );

                    button.setAttribute(
                        'aria-pressed',
                        String(show)
                    );

                });

            });


        // Check form and password confirmation

        function checkForm() {

            const passwordLength = password.value.length;

            const passwordBytes =
                new TextEncoder().encode(password.value).length;

            const validPassword =
                passwordLength >= 6 &&
                passwordLength <= 72 &&
                passwordBytes <= 72;

            const passwordsMatch =
                password.value !== '' &&
                password.value === confirmation.value;


            // Password length validation

            password.setCustomValidity(
                passwordBytes > 72 ?
                @json(__('Password must not exceed 72 bytes.')) :
                ''
            );

            if (password.value === '') {

                password.classList.remove(
                    'is-valid', 'is-invalid'
                );

                passwordHelp.className = 'form-text mb-3';

                passwordHelp.textContent =
                    @json(__('Password must contain at least 6 characters.'));

            } else if (!validPassword) {

                password.classList.remove('is-valid');
                password.classList.add('is-invalid');

                passwordHelp.className =
                    'form-text text-danger mb-3';

                passwordHelp.textContent =
                    passwordBytes > 72 ?
                    @json(__('Password must not exceed 72 bytes.')) :
                    @json(__('Password must contain 6–72 characters.'));

            } else {

                password.classList.remove('is-invalid');
                password.classList.add('is-valid');

                passwordHelp.className =
                    'form-text text-success mb-3';

                passwordHelp.textContent =
                    @json(__('Password length is valid.'));

            }


            // Password matching validation

            confirmation.setCustomValidity(
                confirmation.value !== '' && !passwordsMatch ?
                @json(__('Passwords do not match.')) :
                ''
            );

            if (confirmation.value === '') {

                passwordMatch.textContent = '';

                confirmation.classList.remove(
                    'is-valid', 'is-invalid'
                );

            } else if (passwordsMatch) {

                passwordMatch.textContent = @json(__('Passwords match.'));

                passwordMatch.className =
                    'form-text text-success mb-3';

                confirmation.classList.remove('is-invalid');
                confirmation.classList.add('is-valid');

            } else {

                passwordMatch.textContent =
                    @json(__('Passwords do not match.'));

                passwordMatch.className =
                    'form-text text-danger mb-3';

                confirmation.classList.remove('is-valid');
                confirmation.classList.add('is-invalid');

            }


            // Check all required fields

            const name = document.getElementById('name');

            const surname = document.getElementById('surname');

            const username = document.getElementById('username');

            const email = document.getElementById('email');

            let message = '';

            if (name.value.trim() === '') {

                message = @json(__('Please enter your first name.'));

            } else if (surname.value.trim() === '') {

                message = @json(__('Please enter your last name.'));

            } else if (
                !/^[a-zA-Z0-9_-]{4,50}$/.test(username.value)
            ) {

                message = @json(__('Please enter a valid username.'));

            } else if (!email.validity.valid) {

                message = @json(__('Please enter a valid email address.'));

            } else if (!validPassword) {

                message = @json(__('Please enter a valid password.'));

            } else if (!passwordsMatch) {

                message = @json(__('Please confirm your password.'));

            } else if (!terms.checked) {

                message = @json(__('Please agree to the terms of use.'));

            } else if (!form.checkValidity()) {

                message = @json(__('Please check all form fields.'));

            }

            registerButton.disabled = !terms.checked;

            if (message === '') {

                formStatus.className =
                    'small text-success mb-3';

                formStatus.textContent =
                    @json(__('All fields are valid. You can register now.'));

            } else {

                formStatus.className =
                    'small text-muted mb-3';

                formStatus.textContent = message;

            }

        }


        // Check the form when any field changes

        terms.addEventListener('change', function() {
            registerButton.disabled = !terms.checked;
        });

        form.addEventListener('input', checkForm);

        form.addEventListener('change', checkForm);

        window.addEventListener('pageshow', checkForm);

        checkForm();

    })();
</script>

@endsection