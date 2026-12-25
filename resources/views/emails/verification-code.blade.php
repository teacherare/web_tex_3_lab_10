<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
</head>
<body style="font-family: Arial, sans-serif; color: #333">

    <h2>{{ __('Email verification') }}</h2>

    <p>{{ __('Thank you for registering on our website.') }}</p>

    <p>{{ __('Your verification code is:') }}</p>

    <div style="font-size: 32px;
                font-weight: bold;
                letter-spacing: 6px;
                padding: 15px;
                background: #f2f2f2;
                text-align: center;">
        {{ $code }}
    </div>

    <p>{{ __('This code is valid for 10 minutes.') }}</p>

    <p>{{ __('Please do not share this code with anyone.') }}</p>

    <p>
        {{ __('If you did not register on our website, you can ignore this email.') }}
    </p>

</body>
</html>