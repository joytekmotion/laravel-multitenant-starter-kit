<?php

use Modules\Billing\Models\Plan;
use Modules\Billing\Services\SubscriptionService;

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

test('subscription service detects active subscription via trial period', function () {
    $tenantId = 'sub-trial-'.uniqid();

    // Create a plan first
    $plan = Plan::factory()->create(['tier' => 1]);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update([
        'plan_id' => $plan->id,
        'trial_ends_at' => now()->addDays(7),
    ]);

    tenancy()->initialize($tenant);

    $service = app(SubscriptionService::class);

    expect($service->isActive())->toBeTrue()
        ->and($service->isTrialing())->toBeTrue();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('subscription service detects expired trial', function () {
    $tenantId = 'sub-expired-'.uniqid();

    $plan = Plan::factory()->create(['tier' => 1]);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update([
        'plan_id' => $plan->id,
        'trial_ends_at' => now()->subDays(1),
    ]);

    tenancy()->initialize($tenant);

    $service = app(SubscriptionService::class);

    expect($service->isTrialing())->toBeFalse();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('subscription service returns current plan', function () {
    $tenantId = 'sub-plan-'.uniqid();

    $plan = Plan::factory()->create([
        'name' => 'Pro Plan',
        'slug' => 'pro',
        'tier' => 1,
    ]);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update(['plan_id' => $plan->id]);

    tenancy()->initialize($tenant);

    $service = app(SubscriptionService::class);
    $currentPlan = $service->getCurrentPlan();

    expect($currentPlan)->not->toBeNull()
        ->and($currentPlan->slug)->toBe('pro')
        ->and($currentPlan->name)->toBe('Pro Plan');

    tenancy()->end();
    cleanupTenant($tenant);
});

test('subscription service checks if on specific plan', function () {
    $tenantId = 'sub-isplan-'.uniqid();

    $proPlan = Plan::factory()->create(['slug' => 'pro', 'tier' => 1]);
    Plan::factory()->create(['slug' => 'enterprise', 'tier' => 2]);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update(['plan_id' => $proPlan->id]);

    tenancy()->initialize($tenant);

    $service = app(SubscriptionService::class);

    expect($service->isOnPlan('pro'))->toBeTrue()
        ->and($service->isOnPlan('enterprise'))->toBeFalse();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('subscription service checks plan tier access', function () {
    $tenantId = 'sub-tier-'.uniqid();

    $proPlan = Plan::factory()->create(['slug' => 'pro', 'tier' => 1]);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update(['plan_id' => $proPlan->id]);

    tenancy()->initialize($tenant);

    $service = app(SubscriptionService::class);

    // Pro (tier 1) should have access to tier 0 and 1, but not 2
    expect($service->isOnTierOrHigher(0))->toBeTrue()
        ->and($service->isOnTierOrHigher(1))->toBeTrue()
        ->and($service->isOnTierOrHigher(2))->toBeFalse();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('subscription service returns trial days remaining', function () {
    $tenantId = 'sub-days-'.uniqid();

    $plan = Plan::factory()->create(['tier' => 1]);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update([
        'plan_id' => $plan->id,
        'trial_ends_at' => now()->addDays(7),
    ]);

    tenancy()->initialize($tenant);

    $service = app(SubscriptionService::class);

    expect($service->getTrialDaysRemaining())->toBeGreaterThanOrEqual(6)
        ->and($service->getTrialDaysRemaining())->toBeLessThanOrEqual(7);

    tenancy()->end();
    cleanupTenant($tenant);
});
