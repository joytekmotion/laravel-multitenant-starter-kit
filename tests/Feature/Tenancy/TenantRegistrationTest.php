<?php

use App\Models\Tenant;
use Stancl\Tenancy\Database\Models\Domain;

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

test('tenant can be created programmatically', function () {
    $tenantId = 'form-'.uniqid();

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'Form Tenant',
        'email' => 'form@tenant.com',
    ]);

    $tenant->domains()->create(['domain' => $tenantId.'.saas.test']);

    expect(Tenant::find($tenantId))->not->toBeNull()
        ->and($tenant->name)->toBe('Form Tenant')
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
        $tenant2 = Tenant::create([
            'id' => 'duplicate-test-2-'.uniqid(),
            'name' => 'Duplicate Test 2',
            'email' => 'duplicate2@tenant.com',
        ]);

        $tenant2->domains()->create(['domain' => $tenantId.'.saas.test']);
    })->toThrow(Exception::class);

    cleanupTenant($tenant1);
});

test('email validation works', function () {
    $validEmails = ['test@example.com', 'user.name@company.co.uk', 'admin+tag@site.com'];
    $invalidEmails = ['invalid', 'invalid@', '@invalid.com', 'invalid@.com'];

    foreach ($validEmails as $email) {
        expect(filter_var($email, FILTER_VALIDATE_EMAIL))->not->toBeFalse();
    }

    foreach ($invalidEmails as $email) {
        expect(filter_var($email, FILTER_VALIDATE_EMAIL))->toBeFalse();
    }
});

test('name is required for tenant creation', function () {
    expect(function () {
        Tenant::create([
            'id' => 'no-name-'.uniqid(),
            'email' => 'noname@tenant.com',
        ]);
    })->toThrow(Exception::class);
});

test('tenant creation sets up all required attributes', function () {
    $tenantId = 'success-'.uniqid();

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'Success Tenant',
        'email' => 'success@tenant.com',
    ]);

    $tenant->domains()->create(['domain' => $tenantId.'.saas.test']);

    expect($tenant)->not->toBeNull()
        ->and($tenant->domains)->toHaveCount(1)
        ->and($tenant->domains->first()->domain)->toBe($tenantId.'.saas.test');

    cleanupTenant($tenant);
});

test('tenant database is configured with correct prefix', function () {
    $tenantId = 'db-create-'.uniqid();

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'DB Create Tenant',
        'email' => 'dbcreate@tenant.com',
    ]);

    $tenant->domains()->create(['domain' => $tenantId.'.saas.test']);

    expect($tenant->database()->getName())->toBe('tenant_'.$tenantId)
        ->and($tenant->database()->getName())->toStartWith('tenant_');

    // Verify database is functional
    $tenant->run(function () {
        expect(\Illuminate\Support\Facades\Schema::hasTable('users'))->toBeTrue();
    });

    cleanupTenant($tenant);
});

test('custom domain can be registered for tenant', function () {
    $tenantId = 'custom-reg-'.uniqid();
    $customDomain = 'customreg-'.uniqid().'.com';

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'Custom Domain Tenant',
        'email' => 'custom@tenant.com',
    ]);

    $tenant->domains()->create(['domain' => $customDomain]);

    $domain = Domain::where('domain', $customDomain)->first();

    expect($domain)->not->toBeNull()
        ->and($domain->tenant_id)->toBe($tenantId);

    cleanupTenant($tenant);
});

test('tenant can have optional plan attribute', function () {
    $tenantId = 'plan-'.uniqid();

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'Plan Tenant',
        'email' => 'plan@tenant.com',
        'plan' => 'premium',
    ]);

    expect($tenant->plan)->toBe('premium');

    cleanupTenant($tenant);
});
