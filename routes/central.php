<?php

use App\Http\Controllers\TenantRegistrationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Central Domain Routes
|--------------------------------------------------------------------------
|
| Routes for the central domain (non-tenant).
| The User panel (Filament) handles auth routes at /login, /dashboard, etc.
|
*/

// Tenant registration (for creating new tenants)
Route::middleware(['guest'])->group(function () {
    Route::get('/register-tenant', function () {
        return view('tenant.register');
    })->name('tenant.register');

    Route::post('/register-tenant', [TenantRegistrationController::class, 'store'])
        ->name('tenant.store');
});
