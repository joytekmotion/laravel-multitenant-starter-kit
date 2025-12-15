<?php

namespace Modules\Billing\Services;

use Illuminate\Support\Facades\Cache;
use Modules\Billing\Models\Feature;
use Modules\Core\Services\BaseService;
use Modules\Tenant\Models\Tenant;

class FeatureService extends BaseService
{
    /**
     * Check if the current tenant has access to a feature.
     */
    public function tenantHasFeature(string $featureSlug, ?Tenant $tenant = null): bool
    {
        $tenant = $tenant ?? tenant();

        if (! $tenant) {
            return false;
        }

        $cacheKey = "tenant_{$tenant->id}_feature_{$featureSlug}";

        return Cache::remember($cacheKey, now()->addMinutes(15), function () use ($tenant, $featureSlug) {
            return $tenant->hasFeature($featureSlug);
        });
    }

    /**
     * Get the limit for a feature for the current tenant.
     */
    public function getFeatureLimit(string $featureSlug, string $limitKey, ?Tenant $tenant = null): mixed
    {
        $tenant = $tenant ?? tenant();

        if (! $tenant) {
            return null;
        }

        return $tenant->getFeatureLimit($featureSlug, $limitKey);
    }

    /**
     * Get all features available to a tenant.
     */
    public function getTenantFeatures(?Tenant $tenant = null): array
    {
        $tenant = $tenant ?? tenant();

        if (! $tenant || ! $tenant->plan) {
            return [];
        }

        $cacheKey = "tenant_{$tenant->id}_all_features";

        return Cache::remember($cacheKey, now()->addMinutes(15), function () use ($tenant) {
            return $tenant->plan->featureRecords()
                ->where('is_active', true)
                ->pluck('slug')
                ->toArray();
        });
    }

    /**
     * Clear feature cache for a tenant.
     */
    public function clearTenantFeatureCache(Tenant $tenant): void
    {
        Cache::forget("tenant_{$tenant->id}_all_features");

        // Clear individual feature caches - query central database
        $features = Feature::on('mysql')->pluck('slug');
        foreach ($features as $slug) {
            Cache::forget("tenant_{$tenant->id}_feature_{$slug}");
        }
    }

    /**
     * Get all available features grouped by category.
     */
    public function getAllFeaturesGrouped(): array
    {
        return Feature::active()
            ->orderBy('category')
            ->orderBy('sort_order')
            ->get()
            ->groupBy('category')
            ->toArray();
    }
}
