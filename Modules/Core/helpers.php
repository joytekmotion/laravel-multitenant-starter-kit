<?php

use Modules\Billing\Services\FeatureService;
use Modules\Billing\Services\SubscriptionService;
use Modules\Tenant\Models\TenantUser;

if (! function_exists('tenant_user')) {
    /**
     * Get the current tenant user.
     */
    function tenant_user(): ?TenantUser
    {
        return auth('tenant')->user();
    }
}

if (! function_exists('has_role')) {
    /**
     * Check if current tenant user has a role.
     */
    function has_role(string|array $roles): bool
    {
        $user = tenant_user();

        return $user && $user->hasAnyRole((array) $roles);
    }
}

if (! function_exists('has_permission')) {
    /**
     * Check if current tenant user has a permission.
     */
    function has_permission(string|array $permissions): bool
    {
        $user = tenant_user();

        return $user && $user->hasAnyPermission((array) $permissions);
    }
}

if (! function_exists('has_feature')) {
    /**
     * Check if current tenant has a feature.
     */
    function has_feature(string $feature): bool
    {
        return app(FeatureService::class)->tenantHasFeature($feature);
    }
}

if (! function_exists('feature_limit')) {
    /**
     * Get a feature limit for the current tenant.
     */
    function feature_limit(string $feature, string $limitKey): mixed
    {
        return app(FeatureService::class)->getFeatureLimit($feature, $limitKey);
    }
}

if (! function_exists('on_plan')) {
    /**
     * Check if current tenant is on a specific plan.
     */
    function on_plan(string ...$plans): bool
    {
        $service = app(SubscriptionService::class);
        foreach ($plans as $plan) {
            if ($service->isOnPlan($plan)) {
                return true;
            }
        }

        return false;
    }
}

if (! function_exists('is_subscribed')) {
    /**
     * Check if current tenant has an active subscription.
     */
    function is_subscribed(): bool
    {
        return app(SubscriptionService::class)->isActive();
    }
}

if (! function_exists('is_trialing')) {
    /**
     * Check if current tenant is in trial period.
     */
    function is_trialing(): bool
    {
        return app(SubscriptionService::class)->isTrialing();
    }
}

if (! function_exists('current_plan')) {
    /**
     * Get the current tenant's plan name.
     */
    function current_plan(): ?string
    {
        return app(SubscriptionService::class)->getCurrentPlanName();
    }
}
