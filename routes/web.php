<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminFormAutofillController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EducationController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\EvaluationAdminController;
use App\Http\Controllers\ExperienceController;
use App\Http\Controllers\MessageAdminController;
use App\Http\Controllers\OnlineBookController;
use App\Http\Controllers\OtherController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\PublicationExtractionController;
use App\Http\Controllers\ScientificMetricController;
use App\Http\Controllers\StudentAuthController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentModerationController;
use App\Http\Controllers\StudentSubmissionController;
use App\Http\Controllers\TeachingController;
use App\Http\Controllers\TranslationController;
use App\Http\Controllers\UserAdminController;
use Illuminate\Support\Facades\Route;

Route::post('/language/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['en', 'uz'], true), 404);

    session(['locale' => $locale]);

    return back();
})->name('language.switch');

Route::middleware('guest')->group(function () {

    Route::view('/login', 'auth.login')
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1,admin-login')
        ->name('login.store');

    Route::view('/register', 'auth.register')
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:3,10')
        ->name('register.store');

    Route::get(
        '/email/verify',
        [AuthController::class, 'verificationNotice']
    )
        ->name('verification.notice');

    Route::post(
        '/email/verify',
        [EmailVerificationController::class, 'verify']
    )
        ->middleware('throttle:20,1,email-verify')
        ->name('verification.verify');

    Route::post(
        '/email/resend',
        [EmailVerificationController::class, 'resend']
    )
        ->middleware('throttle:10,1,email-resend')
        ->name('verification.resend');

    Route::get(
        '/email/verified',
        [EmailVerificationController::class, 'complete']
    )
        ->name('verification.complete');

    Route::view('/student/login', 'auth.student-login')
        ->name('student.login');

    Route::post(
        '/student/login',
        [StudentAuthController::class, 'login']
    )
        ->middleware('throttle:5,1,student-login')
        ->name('student.login.store');

    // Parolni tiklash routelari

    Route::view('/forgot-password', 'auth.forgot-password')
        ->name('password.request');

    Route::post(
        '/forgot-password',
        [PasswordResetController::class, 'sendResetLink']
    )
        ->middleware('throttle:3,10,password-email')
        ->name('password.email');

    Route::get(
        '/reset-password/{token}',
        [PasswordResetController::class, 'showResetForm']
    )
        ->name('password.reset');

    Route::post(
        '/reset-password',
        [PasswordResetController::class, 'reset']
    )
        ->middleware('throttle:5,1,password-reset')
        ->name('password.update');
});

Route::post('/student/logout', [StudentAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('student.logout');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get(
    '/',
    [PortfolioController::class, 'home']
)->name('home');

Route::get(
    '/education',
    [PortfolioController::class, 'education']
)->name('edu');

Route::get(
    '/experience',
    [PortfolioController::class, 'experience']
)->name('exp');

Route::get(
    '/publications',
    [PortfolioController::class, 'publications']
)->name('pub');

Route::get(
    '/teaching',
    [PortfolioController::class, 'teaching']
)->name('teach');

Route::get(
    '/students',
    [PortfolioController::class, 'students']
)->name('stud');

Route::get(
    '/other',
    [PortfolioController::class, 'other']
)->name('other');

Route::get(
    '/connection',
    [PortfolioController::class, 'connection']
)->name('conn');

// formalar uchun routelar
Route::post(
    '/connection/xabar',
    [PortfolioController::class, 'xabarSaqla']
)->middleware('throttle:contact-form')
    ->name('xabar.saqla');

Route::post(
    '/connection/baho',
    [PortfolioController::class, 'bahoSaqla']
)->middleware('throttle:evaluation-form')
    ->name('baho.saqla');

// Admin sahifa uchun routelar

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'active', 'role:admin'])
    ->group(function () {

        Route::get(
            '/',
            [AdminDashboardController::class, 'index']
        )->name('dashboard');

        // Home / Profile
        Route::get(
            '/home',
            [ProfileController::class, 'edit']
        )->name('home.edit');

        Route::put(
            '/home',
            [ProfileController::class, 'update']
        )->name('home.update');

        // Portfolio CRUD bo‘limlari
        Route::resource(
            'education',
            EducationController::class
        )->except('show');

        Route::resource(
            'experience',
            ExperienceController::class
        )->except('show');

        Route::post(
            '/publications/extract',
            PublicationExtractionController::class
        )
            ->middleware('throttle:admin-publication-extraction')
            ->name('publications.extract');

        Route::post(
            '/ai-autofill/{section}',
            [AdminFormAutofillController::class, 'extract']
        )
            ->whereIn('section', [
                'education',
                'experience',
                'teaching',
                'others',
            ])
            ->middleware('throttle:admin-form-autofill')
            ->name('ai-autofill.extract');

        Route::resource(
            'publications',
            PublicationController::class
        )->except('show');

        Route::post('/online-books/extract', [OnlineBookController::class, 'extract'])
            ->middleware('throttle:admin-form-autofill')
            ->name('online-books.extract');

        Route::resource('online-books', OnlineBookController::class);

        Route::get(
            '/scientific-metrics',
            [ScientificMetricController::class, 'index']
        )->name('scientific-metrics.index');

        Route::put(
            '/scientific-metrics',
            [ScientificMetricController::class, 'update']
        )
            ->middleware('throttle:admin-scientific-metrics-update')
            ->name('scientific-metrics.update');

        Route::resource(
            'teaching',
            TeachingController::class
        )->except('show');

        Route::resource(
            'students',
            StudentController::class
        )->except('show');

        Route::resource(
            'others',
            OtherController::class
        )->except('show');

        // Messages
        Route::get(
            '/messages',
            [MessageAdminController::class, 'index']
        )->name('messages.index');

        Route::get(
            '/messages/{message}',
            [MessageAdminController::class, 'show']
        )->name('messages.show');

        Route::patch(
            '/messages/{message}',
            [MessageAdminController::class, 'update']
        )->name('messages.update');

        Route::delete(
            '/messages/{message}',
            [MessageAdminController::class, 'destroy']
        )->name('messages.destroy');

        // Website Evaluations
        Route::get(
            '/evaluations',
            [EvaluationAdminController::class, 'index']
        )->name('evaluations.index');

        Route::get(
            '/evaluations/{evaluation}',
            [EvaluationAdminController::class, 'show']
        )->name('evaluations.show');

        Route::patch(
            '/evaluations/{evaluation}',
            [EvaluationAdminController::class, 'update']
        )->name('evaluations.update');

        Route::delete(
            '/evaluations/{evaluation}',
            [EvaluationAdminController::class, 'destroy']
        )->name('evaluations.destroy');

        Route::get(
            '/users',
            [UserAdminController::class, 'index']
        )
            ->name('users.index');

        Route::patch(
            '/users/{user}',
            [UserAdminController::class, 'update']
        )
            ->name('users.update');

        Route::get(
            '/student-moderation',
            [StudentModerationController::class, 'index']
        )
            ->name('students.moderation.index');

        Route::patch(
            '/student-moderation/{student}',
            [StudentModerationController::class, 'update']
        )
            ->name('students.moderation.update');

        Route::post(
            '/translate',
            [TranslationController::class, 'translate']
        )
            ->middleware('throttle:5,1')
            ->name('translation.translate');
    });

Route::prefix('student')
    ->name('student.')
    ->middleware([
        'auth',
        'active',
        'role:standard_user,extended_user',
    ])
    ->group(function () {

        Route::get(
            '/information',
            [StudentSubmissionController::class, 'form']
        )
            ->name('form');

        Route::post(
            '/information',
            [StudentSubmissionController::class, 'store']
        )
            ->middleware('throttle:3,1,student-save')
            ->name('store');
    });

Route::get(
    '/student-photos/{student}/{field}',
    [StudentSubmissionController::class, 'photo']
)
    ->whereIn('field', ['card_photo', 'profile_photo'])
    ->name('student.photo');
