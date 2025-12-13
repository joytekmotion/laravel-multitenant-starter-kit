<?php

namespace Modules\Auth\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    protected string $name = 'Auth';

    /**
     * Called before routes are registered.
     *
     * Register any model bindings or pattern based filters.
     */
    public function boot(): void
    {
        parent::boot();
    }

    /**
     * Define the routes for the application.
     */
    public function map(): void
    {
        $this->mapApiRoutes();
        $this->mapAuthRoutes();
    }

    /**
     * Define the auth routes based on tenant context.
     *
     * These routes load different files based on whether we're in a tenant or central context.
     */
    protected function mapAuthRoutes(): void
    {
        // Determine which routes to load based on tenant context
        $isTenantContext = function_exists('tenant') && tenant();

        if ($isTenantContext) {
            // Load tenant auth routes (includes registration)
            Route::group([], module_path($this->name, '/routes/tenant.php'));
        } else {
            // Load central auth routes (no registration - users created by super admins)
            Route::group([], module_path($this->name, '/routes/central.php'));
        }
    }

    /**
     * Define the "api" routes for the application.
     *
     * These routes are typically stateless.
     */
    protected function mapApiRoutes(): void
    {
        if (file_exists(module_path($this->name, '/routes/api.php'))) {
            Route::middleware('api')->prefix('api')->name('api.')->group(module_path($this->name, '/routes/api.php'));
        }
    }
}
