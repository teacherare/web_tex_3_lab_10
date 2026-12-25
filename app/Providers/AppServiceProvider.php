<?php

namespace App\Providers;

use App\Models\User;
use App\Services\EmailVerificationService;
use App\Services\PublicScientificMetricProfileSource;
use App\Services\ScientificMetricProfileSource;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            ScientificMetricProfileSource::class,
            PublicScientificMetricProfileSource::class,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(
            'portfolio.user.registered',
            function (User $user) {

                try {
                    app(EmailVerificationService::class)
                        ->send($user);

                    session()->flash(
                        'status',
                        'Verification code has been sent.'
                    );
                } catch (ValidationException $e) {

                    session()->flash(
                        'status',
                        $e->errors()['code'][0]
                    );
                }
            }
        );
        Gate::define(
            'manage-users',
            fn (User $user) => $user->role === 'admin'
                && $user->is_active
                && $user->hasVerifiedEmail()
        );
        Gate::define(
            'moderate-students',
            fn (User $user) => $user->role === 'admin'
                && $user->is_active
                && $user->hasVerifiedEmail()
        );

        RateLimiter::for('contact-form', function (Request $request) {
            return Limit::perMinutes(10, 2)
                ->by($request->ip());
        });

        RateLimiter::for('evaluation-form', function (Request $request) {
            return Limit::perMinutes(10, 2)
                ->by($request->ip());
        });

        RateLimiter::for('admin-publication-extraction', function (Request $request) {
            return Limit::perMinutes(1, 10)
                ->by('publication-extraction:'.($request->user()?->getAuthIdentifier() ?? $request->ip()));
        });

        RateLimiter::for('admin-form-autofill', function (Request $request) {
            return Limit::perMinutes(1, 10)
                ->by('form-autofill:'.($request->user()?->getAuthIdentifier() ?? $request->ip()));
        });

        RateLimiter::for('admin-scientific-metrics-update', function (Request $request) {
            return Limit::perMinutes(1, 5)
                ->by('scientific-metrics:'.($request->user()?->getAuthIdentifier() ?? $request->ip()));
        });
    }
}
