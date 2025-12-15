<?php

namespace Modules\Billing\Services;

use Modules\Billing\Models\Plan;
use Modules\Core\Services\BaseService;
use Modules\Tenant\Models\Tenant;

class SubscriptionService extends BaseService
{
    /**
     * Check if tenant has an active subscription.
     */
    public function isActive(?Tenant $tenant = null): bool
    {
        $tenant = $tenant ?? tenant();

        if (! $tenant) {
            return false;
        }

        return $tenant->hasActiveSubscription();
    }

    /**
     * Check if tenant is in trial period.
     */
    public function isTrialing(?Tenant $tenant = null): bool
    {
        $tenant = $tenant ?? tenant();

        if (! $tenant) {
            return false;
        }

        return $tenant->trial_ends_at && $tenant->trial_ends_at->isFuture();
    }

    /**
     * Get remaining trial days.
     */
    public function getTrialDaysRemaining(?Tenant $tenant = null): int
    {
        $tenant = $tenant ?? tenant();

        if (! $tenant || ! $tenant->trial_ends_at) {
            return 0;
        }

        return max(0, now()->diffInDays($tenant->trial_ends_at, false));
    }

    /**
     * Check if tenant is on a specific plan.
     */
    public function isOnPlan(string $planSlug, ?Tenant $tenant = null): bool
    {
        $tenant = $tenant ?? tenant();

        if (! $tenant || ! $tenant->plan) {
            return false;
        }

        return $tenant->plan->slug === $planSlug;
    }

    /**
     * Check if tenant is on a plan tier or higher.
     */
    public function isOnTierOrHigher(int $tier, ?Tenant $tenant = null): bool
    {
        $tenant = $tenant ?? tenant();

        if (! $tenant) {
            return false;
        }

        return $tenant->isOnPlanTier($tier);
    }

    /**
     * Get current plan name.
     */
    public function getCurrentPlanName(?Tenant $tenant = null): ?string
    {
        $tenant = $tenant ?? tenant();

        return $tenant?->plan?->name;
    }

    /**
     * Get current plan.
     */
    public function getCurrentPlan(?Tenant $tenant = null): ?Plan
    {
        $tenant = $tenant ?? tenant();

        return $tenant?->plan;
    }

    /**
     * Create subscription (placeholder for billing integration).
     */
    public function createSubscription(Plan $plan, $tenant): void
    {
        // Placeholder for subscription creation
        // To be implemented with Stripe/Paddle integration
    }
}
