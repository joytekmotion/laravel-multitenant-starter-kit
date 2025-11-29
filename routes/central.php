<?php

use App\Http\Controllers\TenantRegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware(['guest'])->group(function () {
    Route::get('/register-tenant', function () {
        return view('tenant.register');
    })->name('tenant.register');

    Route::post('/register-tenant', [TenantRegistrationController::class, 'store'])
        ->name('tenant.store');
});
