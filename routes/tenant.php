<?php

declare(strict_types=1);

use App\Livewire\Settings\Appearance;
use App\Livewire\Settings\Password;
use App\Livewire\Settings\Profile;
use App\Livewire\Settings\TwoFactor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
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

// Dashboard (requires verified email)
Route::view('dashboard', 'dashboard')
    ->middleware(['auth:tenant', 'verified'])
    ->name('dashboard');

// Settings routes
Route::middleware(['auth:tenant'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::get('settings/profile', Profile::class)->name('profile.edit');
    Route::get('settings/password', Password::class)->name('user-password.edit');
    Route::get('settings/appearance', Appearance::class)->name('appearance.edit');

    Route::get('settings/two-factor', TwoFactor::class)
        ->middleware(
            when(
                Features::canManageTwoFactorAuthentication()
                    && Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'),
                ['password.confirm'],
                [],
            ),
        )
        ->name('two-factor.show');
});
