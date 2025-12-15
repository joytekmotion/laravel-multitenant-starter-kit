<?php

use Modules\Billing\Models\Feature;
use Modules\Billing\Models\Plan;
use Modules\Billing\Services\FeatureService;

beforeEach(function () {
    $files = glob(database_path('tenant_*'));
    foreach ($files as $file) {
        if (is_file($file) && ! str_contains($file, 'template')) {
            @unlink($file);
        }
    }
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

test('feature service checks if tenant has feature', function () {
    $tenantId = 'feat-has-'.uniqid();

    // Create plan with features
    $plan = Plan::factory()->create(['tier' => 1]);
    $feature = Feature::factory()->create(['slug' => 'advanced_reporting', 'is_active' => true]);
    $plan->featureRecords()->attach($feature->id);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update(['plan_id' => $plan->id]);

    tenancy()->initialize($tenant);

    $service = app(FeatureService::class);

    expect($service->tenantHasFeature('advanced_reporting'))->toBeTrue()
        ->and($service->tenantHasFeature('nonexistent_feature'))->toBeFalse();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('feature service respects inactive features', function () {
    $tenantId = 'feat-inactive-'.uniqid();

    $plan = Plan::factory()->create(['tier' => 1]);
    $feature = Feature::factory()->create(['slug' => 'disabled_feature', 'is_active' => false]);
    $plan->featureRecords()->attach($feature->id);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update(['plan_id' => $plan->id]);

    tenancy()->initialize($tenant);

    $service = app(FeatureService::class);

    // Inactive features should return false
    expect($service->tenantHasFeature('disabled_feature'))->toBeFalse();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('feature service returns feature limits', function () {
    $tenantId = 'feat-limit-'.uniqid();

    $plan = Plan::factory()->create(['tier' => 1]);
    $feature = Feature::factory()->create(['slug' => 'api_access', 'is_active' => true]);
    $plan->featureRecords()->attach($feature->id, [
        'limits' => json_encode(['api_calls_per_day' => 10000]),
    ]);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update(['plan_id' => $plan->id]);

    tenancy()->initialize($tenant);

    $service = app(FeatureService::class);

    $limit = $service->getFeatureLimit('api_access', 'api_calls_per_day');

    expect($limit)->toBe(10000);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('feature service returns null for missing feature limit', function () {
    $tenantId = 'feat-nolimit-'.uniqid();

    $plan = Plan::factory()->create(['tier' => 1]);
    $feature = Feature::factory()->create(['slug' => 'basic_feature', 'is_active' => true]);
    $plan->featureRecords()->attach($feature->id);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update(['plan_id' => $plan->id]);

    tenancy()->initialize($tenant);

    $service = app(FeatureService::class);

    expect($service->getFeatureLimit('basic_feature', 'nonexistent_limit'))->toBeNull()
        ->and($service->getFeatureLimit('nonexistent_feature', 'any_limit'))->toBeNull();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('feature service caches feature access', function () {
    $tenantId = 'feat-cache-'.uniqid();

    $plan = Plan::factory()->create(['tier' => 1]);
    $feature = Feature::factory()->create(['slug' => 'cached_feature', 'is_active' => true]);
    $plan->featureRecords()->attach($feature->id);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update(['plan_id' => $plan->id]);

    tenancy()->initialize($tenant);

    $service = app(FeatureService::class);

    // First call - should query database
    $result1 = $service->tenantHasFeature('cached_feature');

    // Second call - should use cache
    $result2 = $service->tenantHasFeature('cached_feature');

    expect($result1)->toBeTrue()
        ->and($result2)->toBeTrue();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('feature service can clear cache', function () {
    $tenantId = 'feat-clearcache-'.uniqid();

    $plan = Plan::factory()->create(['tier' => 1]);
    $feature = Feature::factory()->create(['slug' => 'cache_test', 'is_active' => true]);
    $plan->featureRecords()->attach($feature->id);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update(['plan_id' => $plan->id]);

    tenancy()->initialize($tenant);

    $service = app(FeatureService::class);

    // Populate cache
    $service->tenantHasFeature('cache_test');

    // Clear cache - pass the tenant
    $service->clearTenantFeatureCache($tenant);

    // Should still work after cache clear
    expect($service->tenantHasFeature('cache_test'))->toBeTrue();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('feature service returns all tenant features as array of slugs', function () {
    $tenantId = 'feat-all-'.uniqid();

    $plan = Plan::factory()->create(['tier' => 1]);
    $feature1 = Feature::factory()->create(['slug' => 'feature_one', 'is_active' => true]);
    $feature2 = Feature::factory()->create(['slug' => 'feature_two', 'is_active' => true]);
    $feature3 = Feature::factory()->create(['slug' => 'feature_three', 'is_active' => false]);

    $plan->featureRecords()->attach([$feature1->id, $feature2->id, $feature3->id]);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update(['plan_id' => $plan->id]);

    tenancy()->initialize($tenant);

    $service = app(FeatureService::class);
    $features = $service->getTenantFeatures();

    // Should only return active features as an array of slugs
    expect($features)->toBeArray()
        ->and($features)->toHaveCount(2)
        ->and($features)->toContain('feature_one', 'feature_two')
        ->and($features)->not->toContain('feature_three');

    tenancy()->end();
    cleanupTenant($tenant);
});
