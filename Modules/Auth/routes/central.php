<?php

use Illuminate\Support\Facades\Route;
use Modules\Auth\Livewire\Central\ConfirmPassword;
use Modules\Auth\Livewire\Central\ForgotPassword;
use Modules\Auth\Livewire\Central\Login;
use Modules\Auth\Livewire\Central\ResetPassword;
use Modules\Auth\Livewire\Central\TwoFactorChallenge;
use Modules\Auth\Livewire\Central\VerifyEmail;

/*
|--------------------------------------------------------------------------
| Central Domain Auth Routes (Web Guard)
|--------------------------------------------------------------------------
|
| These routes handle authentication for tenant owners on the central domain.
| Self-registration is disabled - users are created by super admins only.
|
*/

// Guest routes (no registration - users created by super admins)
Route::middleware(['web', 'guest:web'])->group(function () {
    Route::get('login', Login::class)->name('login');
    Route::get('forgot-password', ForgotPassword::class)->name('password.request');
    Route::get('reset-password/{token}', ResetPassword::class)->name('password.reset');
    Route::get('two-factor-challenge', TwoFactorChallenge::class)->name('two-factor.login');
});

// Authenticated routes
Route::middleware(['web', 'auth:web'])->group(function () {
    Route::get('verify-email', VerifyEmail::class)
        ->middleware('signed')
        ->name('verification.notice');

    Route::get('confirm-password', ConfirmPassword::class)
        ->name('password.confirm');
});
