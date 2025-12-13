<?php

use Illuminate\Support\Facades\Route;
use Modules\Auth\Livewire\Tenant\ConfirmPassword;
use Modules\Auth\Livewire\Tenant\ForgotPassword;
use Modules\Auth\Livewire\Tenant\Login;
use Modules\Auth\Livewire\Tenant\Register;
use Modules\Auth\Livewire\Tenant\ResetPassword;
use Modules\Auth\Livewire\Tenant\TwoFactorChallenge;
use Modules\Auth\Livewire\Tenant\VerifyEmail;

/*
|--------------------------------------------------------------------------
| Tenant Domain Auth Routes (Tenant Guard)
|--------------------------------------------------------------------------
|
| These routes handle authentication for tenant users on tenant domains.
| Self-registration is enabled for tenant users.
|
*/

// Guest routes (registration enabled)
Route::middleware(['web', 'guest:tenant'])->group(function () {
    Route::get('login', Login::class)->name('login');
    Route::get('register', Register::class)->name('register');
    Route::get('forgot-password', ForgotPassword::class)->name('password.request');
    Route::get('reset-password/{token}', ResetPassword::class)->name('password.reset');
    Route::get('two-factor-challenge', TwoFactorChallenge::class)->name('two-factor.login');
});

// Authenticated routes
Route::middleware(['web', 'auth:tenant'])->group(function () {
    Route::get('verify-email', VerifyEmail::class)
        ->middleware('signed')
        ->name('verification.notice');

    Route::get('confirm-password', ConfirmPassword::class)
        ->name('password.confirm');
});
