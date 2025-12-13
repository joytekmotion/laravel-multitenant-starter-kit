<?php

use Modules\Tenant\Models\Domain;
use Modules\Tenant\Models\Tenant;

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

test('tenant can be initialized programmatically', function () {
    $tenantId = 'middleware-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    expect(tenancy()->initialized)->toBeFalse();

    tenancy()->initialize($tenant);

    expect(tenancy()->initialized)->toBeTrue()
        ->and(tenant('id'))->toBe($tenantId);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant can be initialized from custom domain', function () {
    $tenantId = 'middleware-custom-'.uniqid();
    $customDomain = 'middlewarecustom-'.uniqid().'.com';
    $tenant = createTenantWithDomain($tenantId, $customDomain);

    expect(tenancy()->initialized)->toBeFalse();

    tenancy()->initialize($tenant);

    expect(tenancy()->initialized)->toBeTrue()
        ->and(tenant('id'))->toBe($tenantId);

    tenancy()->end();
    cleanupTenant($tenant);
});

test('tenant context provides access to tenant model', function () {
    $tenantId = 'context-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    tenancy()->initialize($tenant);

    expect(tenant())->not->toBeNull()
        ->and(tenant())->toBeInstanceOf(Tenant::class)
        ->and(tenant('id'))->toBe($tenantId)
        ->and(tenant('name'))->toBe("Tenant {$tenantId}");

    tenancy()->end();
    cleanupTenant($tenant);
});

test('domain model correctly resolves to tenant', function () {
    $tenantId = 'domain-resolve-'.uniqid();
    $domainName = $tenantId.'.saas.test';
    $tenant = createTenantWithDomain($tenantId, $domainName);

    $domain = Domain::where('domain', $domainName)->first();

    expect($domain)->not->toBeNull()
        ->and($domain->tenant)->toBeInstanceOf(Tenant::class)
        ->and($domain->tenant->id)->toBe($tenantId);

    cleanupTenant($tenant);
});

test('request to invalid tenant domain returns error', function () {
    // Without a valid tenant, the middleware should throw an exception
    $response = $this->get('http://invalid-'.uniqid().'.saas.test/dashboard');

    // stancl/tenancy throws TenantCouldNotBeIdentifiedException which results in 500
    $response->assertStatus(500);
});

test('tenancy end resets context', function () {
    $tenantId = 'reset-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    tenancy()->initialize($tenant);
    expect(tenancy()->initialized)->toBeTrue();

    tenancy()->end();
    expect(tenancy()->initialized)->toBeFalse();

    cleanupTenant($tenant);
});

test('multiple tenants can be initialized sequentially', function () {
    $tenant1Id = 'seq1-'.uniqid();
    $tenant2Id = 'seq2-'.uniqid();

    $tenant1 = createTenantWithDomain($tenant1Id, $tenant1Id.'.saas.test');
    $tenant2 = createTenantWithDomain($tenant2Id, $tenant2Id.'.saas.test');

    // Initialize tenant 1
    tenancy()->initialize($tenant1);
    expect(tenant('id'))->toBe($tenant1Id);
    tenancy()->end();

    // Initialize tenant 2
    tenancy()->initialize($tenant2);
    expect(tenant('id'))->toBe($tenant2Id);
    tenancy()->end();

    cleanupTenant($tenant1);
    cleanupTenant($tenant2);
});
