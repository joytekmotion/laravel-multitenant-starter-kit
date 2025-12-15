<?php

use Illuminate\Support\Facades\Route;
use Modules\Auth\Http\Controllers\Api\Central\AuthController;

/*
|--------------------------------------------------------------------------
| Central API Routes
|--------------------------------------------------------------------------
|
| API routes for Tenant Owners (User model) on the central domain.
| These routes are prefixed with /api/v1 and use the web guard.
|
*/

Route::prefix('v1')->group(function () {
    // Public routes
    Route::post('/auth/login', [AuthController::class, 'login']);

    // Protected routes (for Tenant Owners only)
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/user', [AuthController::class, 'user']);

        // Tenant management
        Route::get('/tenants', function () {
            return response()->json([
                'success' => true,
                'data' => auth()->user()->tenants,
            ]);
        });
    });
});
