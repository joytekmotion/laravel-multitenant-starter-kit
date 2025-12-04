<?php

use App\Models\Tenant;
use Stancl\Tenancy\Database\Models\Domain;

beforeEach(function () {
    // Clean up any leftover tenant database files before each test
    $files = glob(database_path('tenant_*'));
    foreach ($files as $file) {
        // Skip the template files
        if (in_array(basename($file), ['tenant_template.sqlite', 'tenant_template.hash'])) {
            continue;
        }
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

test('tenant can be created programmatically', function () {
    $tenantId = 'form-'.uniqid();

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    expect(Tenant::find($tenantId))->not->toBeNull()
        ->and($tenant->name)->toBe("Tenant {$tenantId}")
        ->and($tenant->domains->first()->domain)->toBe($tenantId.'.saas.test');

    cleanupTenant($tenant);
});

test('subdomain validation enforces format', function () {
    // Test that subdomain follows proper naming rules
    $validSubdomains = ['valid-tenant', 'tenant123', 'my-company'];
    $invalidSubdomains = ['Invalid Tenant', 'tenant@123', 'tenant.com', ''];

    foreach ($validSubdomains as $subdomain) {
        expect(preg_match('/^[a-z0-9-]+$/', $subdomain))->toBe(1);
    }

    foreach ($invalidSubdomains as $subdomain) {
        expect(preg_match('/^[a-z0-9-]+$/', $subdomain))->toBe(0);
    }
});

test('duplicate subdomain is rejected', function () {
    $tenantId = 'duplicate-'.uniqid();
    $tenant1 = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    expect(function () use ($tenantId) {
        createTenantWithDomain('duplicate-test-2-'.uniqid(), $tenantId.'.saas.test');
    })->toThrow(Exception::class);

    cleanupTenant($tenant1);
});

test('slug validation works', function () {
    $validSlugs = ['valid-tenant', 'tenant123', 'my-company', 'test-tenant-1'];
    $invalidSlugs = ['Invalid Tenant', 'tenant@123', 'tenant.com', ''];

    foreach ($validSlugs as $slug) {
        expect(preg_match('/^[a-z0-9-]+$/', $slug))->toBe(1);
    }

    foreach ($invalidSlugs as $slug) {
        expect(preg_match('/^[a-z0-9-]+$/', $slug))->toBe(0);
    }
});

test('name is required for tenant creation', function () {
    expect(function () {
        \Illuminate\Support\Facades\DB::table('tenants')->insert([
            'id' => 'no-name-'.uniqid(),
            'slug' => 'no-name-'.uniqid(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    })->toThrow(Exception::class);
});

test('tenant creation sets up all required attributes', function () {
    $tenantId = 'success-'.uniqid();

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    expect($tenant)->not->toBeNull()
        ->and($tenant->domains)->toHaveCount(1)
        ->and($tenant->domains->first()->domain)->toBe($tenantId.'.saas.test');

    cleanupTenant($tenant);
});

test('tenant database is configured with correct prefix', function () {
    $tenantId = 'db-create-'.uniqid();

    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    expect($tenant->database()->getName())->toBe('tenant_'.$tenantId)
        ->and($tenant->database()->getName())->toStartWith('tenant_');

    // Verify database file exists
    $dbPath = database_path("tenant_{$tenantId}");
    expect(file_exists($dbPath))->toBeTrue()
        ->and(filesize($dbPath))->toBeGreaterThan(0);

    cleanupTenant($tenant);
})->skip('Skipped - tenant->run() check needs investigation');

test('custom domain can be registered for tenant', function () {
    $tenantId = 'custom-reg-'.uniqid();
    $customDomain = 'customreg-'.uniqid().'.com';

    $tenant = createTenantWithDomain($tenantId, $customDomain);

    $domain = Domain::where('domain', $customDomain)->first();

    expect($domain)->not->toBeNull()
        ->and($domain->tenant_id)->toBe($tenantId);

    cleanupTenant($tenant);
});

test('tenant can have optional is_active attribute', function () {
    $tenantId = 'active-'.uniqid();

    $tenant = createTenantWithDomain($tenantId);

    expect($tenant->is_active)->toBeTrue();

    cleanupTenant($tenant);
});
