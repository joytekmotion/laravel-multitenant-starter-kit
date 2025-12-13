<?php

use Modules\Tenant\Models\Domain;
use Modules\Tenant\Models\Tenant;
use Modules\Tenant\Models\TenantUser as User;

beforeEach(function () {
    // Clean up any leftover tenant database files before each test
    $files = glob(database_path('tenant_*'));
    foreach ($files as $file) {
        if (is_file($file)) {
            @unlink($file);
        }
    }
});

afterEach(function () {
    // Ensure tenancy is ended after each test
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

test('subdomain tenant is identified correctly', function () {
    $tenantId = 'routing-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    // Verify tenant can be found by domain
    $domain = Domain::where('domain', $tenantId.'.saas.test')->first();
    expect($domain)->not->toBeNull()
        ->and($domain->tenant_id)->toBe($tenantId);

    cleanupTenant($tenant);
});

test('custom domain tenant is identified correctly', function () {
    $tenantId = 'custom-'.uniqid();
    $customDomain = 'mycustomdomain-'.uniqid().'.com';
    $tenant = createTenantWithDomain($tenantId, $customDomain);

    // Verify tenant can be found by custom domain
    $domain = Domain::where('domain', $customDomain)->first();
    expect($domain)->not->toBeNull()
        ->and($domain->tenant_id)->toBe($tenantId);

    cleanupTenant($tenant);
});

test('unknown subdomain cannot be resolved', function () {
    // Verify non-existent domain returns null
    $domain = Domain::where('domain', 'nonexistent-'.uniqid().'.saas.test')->first();
    expect($domain)->toBeNull();
});

test('unknown custom domain cannot be resolved', function () {
    // Verify non-existent custom domain returns null
    $domain = Domain::where('domain', 'unknowndomain-'.uniqid().'.com')->first();
    expect($domain)->toBeNull();
});

test('tenant context enables authenticated user access', function () {
    $tenantId = 'dashboard-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    // Create a user in the tenant context
    $user = $tenant->run(function () {
        return User::factory()->create([
            'email_verified_at' => now(),
        ]);
    });

    // Initialize tenant and verify authentication works
    tenancy()->initialize($tenant);

    // Verify user can be authenticated
    $this->actingAs($user);
    expect(auth()->check())->toBeTrue()
        ->and(auth()->user()->id)->toBe($user->id);

    // Verify tenant context is correct
    expect(tenant('id'))->toBe($tenantId);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('custom domain tenant context works with authentication', function () {
    $tenantId = 'custom-dashboard-'.uniqid();
    $customDomain = 'customdashboard-'.uniqid().'.com';
    $tenant = createTenantWithDomain($tenantId, $customDomain);

    // Create a user in the tenant context
    $user = $tenant->run(function () {
        return User::factory()->create([
            'email_verified_at' => now(),
        ]);
    });

    // Initialize tenant and verify authentication works
    tenancy()->initialize($tenant);

    // Verify user can be authenticated
    $this->actingAs($user);
    expect(auth()->check())->toBeTrue()
        ->and(auth()->user()->id)->toBe($user->id);

    // Verify tenant context is correct
    expect(tenant('id'))->toBe($tenantId);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant can have both subdomain and custom domain', function () {
    $tenantId = 'dual-'.uniqid();
    $customDomain = 'dualaccess-'.uniqid().'.com';

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'Dual Access Tenant',
        'slug' => $tenantId,
    ]);

    // Add both subdomain and custom domain
    $tenant->domains()->create(['domain' => $tenantId.'.saas.test']);
    $tenant->domains()->create(['domain' => $customDomain]);

    expect($tenant->domains)->toHaveCount(2);

    // Verify both domains point to the same tenant
    $subdomainTenant = Domain::where('domain', $tenantId.'.saas.test')->first()->tenant;
    $customDomainTenant = Domain::where('domain', $customDomain)->first()->tenant;

    expect($subdomainTenant->id)->toBe($tenantId)
        ->and($customDomainTenant->id)->toBe($tenantId);

    cleanupTenant($tenant);
});

test('tenant routes contain dashboard', function () {
    $tenantId = 'separate-routes-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    // Tenant context should have dashboard route
    $tenant->run(function () {
        $routes = collect(app('router')->getRoutes())->map(fn ($route) => $route->uri());
        expect($routes)->toContain('dashboard');
    });

    cleanupTenant($tenant);
});

test('domain lookup returns correct tenant', function () {
    $tenantId = 'lookup-'.uniqid();
    $domainName = $tenantId.'.saas.test';
    $tenant = createTenantWithDomain($tenantId, $domainName);

    $domain = Domain::where('domain', $domainName)->first();

    expect($domain)->not->toBeNull()
        ->and($domain->tenant_id)->toBe($tenantId)
        ->and($domain->tenant->id)->toBe($tenantId);

    cleanupTenant($tenant);
});
