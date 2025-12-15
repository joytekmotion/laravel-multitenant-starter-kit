<?php

namespace Modules\Core\Services;

use Modules\Billing\Services\FeatureService;
use Modules\Billing\Services\SubscriptionService;
use Modules\Tenant\Models\TenantUser;

class AccessControlService extends BaseService
{
    public function __construct(
        protected FeatureService $featureService,
        protected SubscriptionService $subscriptionService
    ) {}

    /**
     * Check if user can access a feature (combines role + subscription checks).
     */
    public function canAccess(
        string $feature,
        ?string $permission = null,
        ?TenantUser $user = null
    ): bool {
        $user = $user ?? auth('tenant')->user();

        // Check subscription/feature access
        if (! $this->featureService->tenantHasFeature($feature)) {
            return false;
        }

        // Check user permission if specified
        if ($permission && $user && ! $user->hasPermissionTo($permission)) {
            return false;
        }

        return true;
    }

    /**
     * Check if user has role.
     */
    public function hasRole(string|array $roles, ?TenantUser $user = null): bool
    {
        $user = $user ?? auth('tenant')->user();

        if (! $user) {
            return false;
        }

        return $user->hasRole($roles);
    }

    /**
     * Check if user has any of the given roles.
     */
    public function hasAnyRole(array $roles, ?TenantUser $user = null): bool
    {
        $user = $user ?? auth('tenant')->user();

        if (! $user) {
            return false;
        }

        return $user->hasAnyRole($roles);
    }

    /**
     * Check if user has permission.
     */
    public function hasPermission(string|array $permissions, ?TenantUser $user = null): bool
    {
        $user = $user ?? auth('tenant')->user();

        if (! $user) {
            return false;
        }

        return $user->hasAnyPermission((array) $permissions);
    }

    /**
     * Check if tenant has feature.
     */
    public function hasFeature(string $feature): bool
    {
        return $this->featureService->tenantHasFeature($feature);
    }

    /**
     * Check if on plan or higher tier.
     */
    public function onPlanOrHigher(string ...$planSlugs): bool
    {
        foreach ($planSlugs as $slug) {
            if ($this->subscriptionService->isOnPlan($slug)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if subscription is active.
     */
    public function isSubscribed(): bool
    {
        return $this->subscriptionService->isActive();
    }
}
