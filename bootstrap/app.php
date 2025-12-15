<?php

use App\Http\Middleware\EnsureCentralDomain;
use App\Http\Middleware\EnsureCorrectGuard;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomainOrSubdomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/central.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Central API routes (for Tenant Owners) - only accessible on central domains
            $centralDomains = config('tenancy.central_domains', ['localhost']);
            foreach ($centralDomains as $domain) {
                Route::middleware('api')
                    ->prefix('api')
                    ->domain($domain)
                    ->group(base_path('routes/api/central.php'));
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Register all middleware aliases
        $aliases = [
            'guard' => EnsureCorrectGuard::class,
            'central-domain' => EnsureCentralDomain::class,
            'role' => \Modules\Auth\Http\Middleware\CheckRole::class,
            'permission' => \Modules\Auth\Http\Middleware\CheckPermission::class,
            'feature' => \Modules\Billing\Http\Middleware\CheckFeature::class,
            'subscription' => \Modules\Billing\Http\Middleware\CheckSubscription::class,
            'plan' => \Modules\Billing\Http\Middleware\CheckPlan::class,
        ];

        // Only register tenancy middleware when multi-tenancy is enabled
        if (config('tenancy.enabled', true)) {
            $aliases['tenancy'] = InitializeTenancyByDomainOrSubdomain::class;
            $aliases['prevent-central'] = PreventAccessFromCentralDomains::class;
        }

        $middleware->alias($aliases);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
