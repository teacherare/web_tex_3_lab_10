<?php

namespace App\Services;

use App\Models\User;
use App\Mail\VerificationCodeMail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Events\Verified;
use Closure;
use Throwable;

class EmailVerificationService
{
    public function send(User $user): void
    {
        $this->withLock($user, function () use ($user) {

            $key = 'email-code:' . $user->id;
            $minuteKey = $key . ':minute';
            $hourKey = $key . ':hour';

            if (RateLimiter::tooManyAttempts($minuteKey, 1)) {
                $this->fail('Please wait 60 seconds before requesting a new code.');
            }

            if (RateLimiter::tooManyAttempts($hourKey, 5)) {
                $this->fail('Too many code requests. Please try again later.');
            }

            RateLimiter::hit($minuteKey, 60);
            RateLimiter::hit($hourKey, 3600);

            $previous = Cache::get($key);

            do {
                $code = (string) random_int(100000, 999999);
                $hash = $this->hashCode($user, $code);
            } while ($previous && $previous['hash'] === $hash);

            Cache::put($key, [
                'hash' => $hash,
                'attempts' => 0,
                'expires_at' => now()->addMinutes(10)->timestamp,
            ], 600);

            try {
                Mail::to($user->email)
                    ->send(new VerificationCodeMail($code));
            } catch (Throwable $e) {
                Cache::forget($key);

                report($e);

                $this->fail('Email could not be sent. Please try again later.');
            }
        });
    }

    public function verify(User $user, string $code): void
    {
        $this->withLock($user, function () use ($user, $code) {

            $key = 'email-code:' . $user->id;
            $data = Cache::get($key);

            if (!$data || $data['expires_at'] <= time()) {
                Cache::forget($key);
                $this->fail('The code has expired or is unavailable. Request a new code.');
            }

            if (!hash_equals(
                $data['hash'],
                $this->hashCode($user, $code)
            )) {
                $data['attempts']++;

                if ($data['attempts'] >= 5) {
                    Cache::forget($key);
                    $this->fail('Too many incorrect attempts. Request a new code.');
                }

                Cache::put(
                    $key,
                    $data,
                    max(1, $data['expires_at'] - time())
                );

                $this->fail('Invalid verification code.');
            }

            if (!$user->markEmailAsVerified()) {
                $this->fail('Email verification failed.');
            }

            Cache::forget($key);

            event(new Verified($user));
        });
    }

    private function hashCode(User $user, string $code): string
    {
        return hash_hmac(
            'sha256',
            $user->id . '|' . $user->email . '|' . $code,
            config('app.key')
        );
    }

    private function withLock(User $user, Closure $callback): void
    {
        $lock = Cache::lock(
            'email-verification-lock:' . $user->id,
            120
        );

        if (!$lock->get()) {
            $this->fail('Please try again in a moment.');
        }

        try {
            $user->refresh();

            if (!$user->is_active || $user->hasVerifiedEmail()) {
                $this->fail('Email verification is unavailable.');
            }

            $callback();
        } finally {
            $lock->release();
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'code' => $message,
        ]);
    }
}