<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Auth;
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
| Tenant Routes
|--------------------------------------------------------------------------
|
| Here you can register the tenant routes for your application.
| These routes are loaded by the TenancyServiceProvider and are
| automatically wrapped with tenancy middleware.
|
| Note: Tenant users use the Filament TenantPanel for dashboard and settings.
| These routes handle authentication before users reach the Filament panel.
|
*/

// Guest routes (unauthenticated users only)
Route::middleware(['guest:tenant'])->group(function () {
    Route::get('login', Login::class)->name('login');
    Route::get('register', Register::class)->name('register');
    Route::get('forgot-password', ForgotPassword::class)->name('password.request');
    Route::get('reset-password/{token}', ResetPassword::class)->name('password.reset');
});

// Two-factor challenge (requires partial authentication)
Route::get('two-factor-challenge', TwoFactorChallenge::class)
    ->middleware('guest:tenant')
    ->name('two-factor.login');

// Routes requiring authentication
Route::middleware(['auth:tenant'])->group(function () {
    // Email verification
    Route::get('verify-email', VerifyEmail::class)
        ->name('verification.notice');

    // Password confirmation
    Route::get('confirm-password', ConfirmPassword::class)
        ->name('password.confirm');

    // Logout
    Route::post('logout', function () {
        Auth::guard('tenant')->logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect('/');
    })->name('logout');
});

// Dashboard - redirect to Filament tenant panel
Route::get('dashboard', function () {
    return redirect('/');
})->middleware(['auth:tenant', 'verified'])->name('dashboard');
