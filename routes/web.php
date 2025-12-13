<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Central domain routes. The User panel (Filament) handles authenticated
| routes at the root level (/dashboard, /login, etc.)
|
| Tenant routes are in routes/tenant.php and loaded via TenancyServiceProvider.
|
*/

// Tenant registration
Route::get('register-tenant', function () {
    return view('tenant.register');
})->name('tenant.register');

Route::post('register-tenant', [App\Http\Controllers\TenantRegistrationController::class, 'store'])
    ->name('tenant.store');
