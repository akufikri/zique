<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\QuizAttemptController;
// Home page (landing page)
Route::get('/', function () {
    return view('general.landing');
})->name('home');

// Auth routes (manual - replacing laravel/ui Auth::routes())
Route::prefix('auth')->name('')->group(function () {
    // Login
    Route::get('login', 'App\Http\Controllers\Auth\LoginController@showLoginForm')->name('login');
    Route::post('login', 'App\Http\Controllers\Auth\LoginController@login');
    Route::post('logout', 'App\Http\Controllers\Auth\LoginController@logout')->name('logout');

    // Registration
    Route::get('register', 'App\Http\Controllers\Auth\RegisterController@showRegistrationForm')->name('register');
    Route::post('register', 'App\Http\Controllers\Auth\RegisterController@register');

    // Password Reset
    Route::get('password/reset', 'App\Http\Controllers\Auth\ForgotPasswordController@showLinkRequestForm')->name('password.request');
    Route::post('password/email', 'App\Http\Controllers\Auth\ForgotPasswordController@sendResetLinkEmail')->name('password.email');
    Route::get('password/reset/{token}', 'App\Http\Controllers\Auth\ResetPasswordController@showResetForm')->name('password.reset');
    Route::post('password/reset', 'App\Http\Controllers\Auth\ResetPasswordController@reset')->name('password.update');

    // Email Verification
    Route::get('email/verify', 'App\Http\Controllers\Auth\VerificationController@show')->name('verification.notice');
    Route::get('email/verify/{id}/{hash}', 'App\Http\Controllers\Auth\VerificationController@verify')->name('verification.verify');
    Route::post('email/resend', 'App\Http\Controllers\Auth\VerificationController@resend')->name('verification.resend');

    // Password Confirmation
    Route::get('password/confirm', 'App\Http\Controllers\Auth\ConfirmPasswordController@showConfirmForm')->name('password.confirm');
    Route::post('password/confirm', 'App\Http\Controllers\Auth\ConfirmPasswordController@confirm');
});

// Dashboard (requires auth)
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

// ============================================
// PUBLIC QUIZ ROUTES (for members/participants)
// ============================================
Route::prefix('quiz')->name('quiz.')->group(function () {
    // Public quiz view by slug
    Route::get('/{slug}', [QuizController::class, 'showBySlug'])->name('show');

    // Start quiz attempt
    Route::get('/{slug}/start', [QuizAttemptController::class, 'startBySlug'])
        ->middleware('auth')
        ->name('start');
});

// ============================================
// DASHBOARD QUIZ ROUTES (for creators/admins)
// ============================================
Route::prefix('dashboard')->middleware('auth')->group(function () {
    // Quiz management
    Route::prefix('quizzes')->name('quizzes.')->group(function () {
        // List & CRUD
        Route::get('/', [QuizController::class, 'index'])->name('index');
        Route::get('/my', [QuizController::class, 'myQuizzes'])->name('my');

        Route::middleware('creator')->group(function () {
            Route::get('/create', [QuizController::class, 'create'])->name('create');
            Route::post('/', [QuizController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [QuizController::class, 'edit'])->name('edit');
            Route::get('/{id}', [QuizController::class, 'show'])->name('show');
            Route::put('/{id}', [QuizController::class, 'update'])->name('update');
            Route::delete('/{id}', [QuizController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/publish', [QuizController::class, 'publish'])->name('publish');
            Route::post('/{id}/unpublish', [QuizController::class, 'unpublish'])->name('unpublish');
        });

        // Question management (nested under quiz)
        Route::prefix('{quizId}/questions')->name('questions.')->middleware('creator')->group(function () {
            Route::get('/create', [QuestionController::class, 'create'])->name('create');
            Route::post('/', [QuestionController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [QuestionController::class, 'edit'])->name('edit');
            Route::put('/{id}', [QuestionController::class, 'update'])->name('update');
            Route::delete('/{id}', [QuestionController::class, 'destroy'])->name('destroy');
        });
    });

    // Attempts management
    Route::prefix('attempts')->name('attempts.')->group(function () {
        Route::get('/', [QuizAttemptController::class, 'myAttempts'])->name('my');
        Route::get('/{id}/{question?}', [QuizAttemptController::class, 'show'])->name('show');
        Route::put('/{id}', [QuizAttemptController::class, 'update'])->name('update');
        Route::post('/{id}', [QuizAttemptController::class, 'submit'])->name('submit');
        Route::get('/{id}/result', [QuizAttemptController::class, 'result'])->name('result');
    });
});
