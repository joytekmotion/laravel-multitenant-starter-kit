<?php

use Modules\Billing\Models\Feature;
use Modules\Billing\Models\Plan;
use Modules\Tenant\Models\TenantUser;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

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

test('tenant_user helper returns current tenant user', function () {
    $tenantId = 'helper-user-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        $user = TenantUser::factory()->create(['name' => 'Test User']);
        auth('tenant')->login($user);

        $tenantUser = tenant_user();

        expect($tenantUser)->not->toBeNull()
            ->and($tenantUser->name)->toBe('Test User');

        auth('tenant')->logout();
    });

    cleanupTenant($tenant);
});

test('tenant_user helper returns null when not authenticated', function () {
    $tenantId = 'helper-nouser-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        $tenantUser = tenant_user();

        expect($tenantUser)->toBeNull();
    });

    cleanupTenant($tenant);
});

test('has_role helper checks user role', function () {
    $tenantId = 'helper-role-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'tenant']);

        $user = TenantUser::factory()->create();
        $user->assignRole($adminRole);
        auth('tenant')->login($user);

        expect(has_role('admin'))->toBeTrue()
            ->and(has_role('editor'))->toBeFalse();

        auth('tenant')->logout();
    });

    cleanupTenant($tenant);
});

test('has_permission helper checks user permission', function () {
    $tenantId = 'helper-perm-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        $permission = Permission::firstOrCreate(['name' => 'users.view', 'guard_name' => 'tenant']);
        $role = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'tenant']);
        $role->givePermissionTo($permission);

        $user = TenantUser::factory()->create();
        $user->assignRole($role);
        auth('tenant')->login($user);

        expect(has_permission('users.view'))->toBeTrue()
            ->and(has_permission('users.delete'))->toBeFalse();

        auth('tenant')->logout();
    });

    cleanupTenant($tenant);
});

test('has_feature helper checks tenant feature access', function () {
    $tenantId = 'helper-feat-'.uniqid();

    $plan = Plan::factory()->create(['tier' => 1]);
    $feature = Feature::factory()->create(['slug' => 'test_feature', 'is_active' => true]);
    $plan->featureRecords()->attach($feature->id);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update(['plan_id' => $plan->id]);

    tenancy()->initialize($tenant);

    expect(has_feature('test_feature'))->toBeTrue()
        ->and(has_feature('missing_feature'))->toBeFalse();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('on_plan helper checks current plan', function () {
    $tenantId = 'helper-plan-'.uniqid();

    $plan = Plan::factory()->create(['slug' => 'pro', 'tier' => 1]);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update(['plan_id' => $plan->id]);

    tenancy()->initialize($tenant);

    expect(on_plan('pro'))->toBeTrue()
        ->and(on_plan('enterprise'))->toBeFalse()
        ->and(on_plan('pro', 'enterprise'))->toBeTrue();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('is_subscribed helper checks active subscription', function () {
    $tenantId = 'helper-sub-'.uniqid();

    $plan = Plan::factory()->create(['tier' => 1]);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update([
        'plan_id' => $plan->id,
        'trial_ends_at' => now()->addDays(7),
    ]);

    tenancy()->initialize($tenant);

    expect(is_subscribed())->toBeTrue();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('is_trialing helper checks trial status', function () {
    $tenantId = 'helper-trial-'.uniqid();

    $plan = Plan::factory()->create(['tier' => 1]);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update([
        'plan_id' => $plan->id,
        'trial_ends_at' => now()->addDays(7),
    ]);

    tenancy()->initialize($tenant);

    expect(is_trialing())->toBeTrue();

    tenancy()->end();

    // Test with expired trial
    $tenant->update(['trial_ends_at' => now()->subDays(1)]);

    tenancy()->initialize($tenant);

    expect(is_trialing())->toBeFalse();

    tenancy()->end();
    cleanupTenant($tenant);
});

test('feature_limit helper returns feature limit', function () {
    $tenantId = 'helper-limit-'.uniqid();

    $plan = Plan::factory()->create(['tier' => 1]);
    $feature = Feature::factory()->create(['slug' => 'api_access', 'is_active' => true]);
    $plan->featureRecords()->attach($feature->id, [
        'limits' => json_encode(['api_calls_per_day' => 5000]),
    ]);

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');
    $tenant->update(['plan_id' => $plan->id]);

    tenancy()->initialize($tenant);

    expect(feature_limit('api_access', 'api_calls_per_day'))->toBe(5000)
        ->and(feature_limit('api_access', 'nonexistent'))->toBeNull();

    tenancy()->end();
    cleanupTenant($tenant);
});
