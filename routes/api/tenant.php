<?php

use Illuminate\Support\Facades\Route;
use Modules\Auth\Http\Controllers\Api\Tenant\AuthController;

/*
|--------------------------------------------------------------------------
| Tenant API Routes
|--------------------------------------------------------------------------
|
| API routes for Tenant Users (TenantUser model) on tenant subdomains.
| These routes are prefixed with /api/v1, use tenancy middleware,
| and authenticate against the tenant guard.
|
*/

Route::prefix('v1')->group(function () {
    // Public routes
    Route::post('/auth/login', [AuthController::class, 'login']);

    // Protected routes (for Tenant Users only)
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/user', [AuthController::class, 'user']);

        // Tenant-specific endpoints
        Route::get('/me', function () {
            return response()->json([
                'success' => true,
                'data' => auth('tenant')->user(),
            ]);
        });
    });
});
