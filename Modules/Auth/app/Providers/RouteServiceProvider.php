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
     * Central auth routes are NOT loaded here because the Filament User panel
     * handles authentication at /login using Modules\Auth\Livewire\Central\Login.
     *
     * Tenant auth routes are loaded via TenancyServiceProvider (routes/tenant.php).
     */
    protected function mapAuthRoutes(): void
    {
        // Auth routes are handled by:
        // - Central: Filament User panel (configured in UserPanelProvider)
        // - Tenant: routes/tenant.php (loaded by TenancyServiceProvider)
        //
        // We don't load auth routes here to avoid conflicts with Filament.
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
