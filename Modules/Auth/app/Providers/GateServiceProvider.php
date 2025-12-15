<?php

namespace Modules\Auth\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Modules\Billing\Services\FeatureService;
use Modules\Tenant\Models\TenantUser;
use Modules\Tenant\Policies\RolePolicy;
use Modules\Tenant\Policies\TenantUserPolicy;
use Spatie\Permission\Models\Role;

class GateServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        TenantUser::class => TenantUserPolicy::class,
        Role::class => RolePolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
        $this->registerGates();
    }

    /**
     * Register gates for the application.
     */
    protected function registerGates(): void
    {
        // Role-based gates
        Gate::define('admin', fn (?TenantUser $user) => $user?->hasRole('admin'));

        Gate::define('editor', fn (?TenantUser $user) => $user?->hasAnyRole(['admin', 'editor']));

        Gate::define('viewer', fn (?TenantUser $user) => $user?->hasAnyRole(['admin', 'editor', 'viewer']));

        // Super permission bypass for admins
        Gate::before(function (?TenantUser $user, string $ability) {
            if ($user?->hasRole('admin') && str_starts_with($ability, 'manage-')) {
                return true;
            }

            return null;
        });

        // Feature access gates
        Gate::define('access-advanced-reporting', function (?TenantUser $user) {
            return app(FeatureService::class)->tenantHasFeature('advanced_reporting');
        });

        Gate::define('access-expert-support', function (?TenantUser $user) {
            return app(FeatureService::class)->tenantHasFeature('expert_support');
        });

        Gate::define('access-api-access', function (?TenantUser $user) {
            return app(FeatureService::class)->tenantHasFeature('api_access');
        });

        Gate::define('access-audit-logs', function (?TenantUser $user) {
            return app(FeatureService::class)->tenantHasFeature('audit_logs');
        });

        // Resource management gates
        Gate::define('manage-users', fn (?TenantUser $user) => $user?->hasPermissionTo('users.manage'));

        Gate::define('manage-roles', fn (?TenantUser $user) => $user?->hasPermissionTo('roles.manage'));
    }
}
