<?php

use App\Models\Tenant;
use Illuminate\Support\Carbon;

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

test('tenant can be created with all custom attributes', function () {
    $tenantId = 'custom-'.uniqid();
    $trialEndsAt = now()->addDays(14);

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'Custom Tenant',
        'email' => 'custom@tenant.com',
        'plan' => 'premium',
        'trial_ends_at' => $trialEndsAt,
    ]);

    expect($tenant->id)->toBe($tenantId)
        ->and($tenant->name)->toBe('Custom Tenant')
        ->and($tenant->email)->toBe('custom@tenant.com')
        ->and($tenant->plan)->toBe('premium')
        ->and($tenant->trial_ends_at)->toBeInstanceOf(Carbon::class)
        ->and($tenant->trial_ends_at->format('Y-m-d'))->toBe($trialEndsAt->format('Y-m-d'));

    cleanupTenant($tenant);
});

test('tenant database is configured correctly on creation', function () {
    $tenantId = 'auto-db-'.uniqid();

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'Auto DB Tenant',
        'email' => 'autodb@tenant.com',
    ]);

    $databaseName = $tenant->database()->getName();

    expect($databaseName)->toBe('tenant_'.$tenantId)
        ->and($databaseName)->toStartWith('tenant_');

    // Verify tenant can be initialized and run queries
    $tenant->run(function () {
        expect(\Illuminate\Support\Facades\Schema::hasTable('users'))->toBeTrue();
    });

    cleanupTenant($tenant);
});

test('domain can be attached to tenant', function () {
    $tenantId = 'domain-'.uniqid();

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'Domain Tenant',
        'email' => 'domain@tenant.com',
    ]);

    $domain = $tenant->domains()->create(['domain' => $tenantId.'.saas.test']);

    expect($domain->domain)->toBe($tenantId.'.saas.test')
        ->and($domain->tenant_id)->toBe($tenantId)
        ->and($tenant->domains)->toHaveCount(1);

    cleanupTenant($tenant);
});

test('tenant can have multiple domains (subdomain + custom domain)', function () {
    $tenantId = 'multi-domain-'.uniqid();

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'Multi Domain Tenant',
        'email' => 'multi@tenant.com',
    ]);

    $tenant->domains()->create(['domain' => $tenantId.'.saas.test']);
    $tenant->domains()->create(['domain' => 'customdomain-'.uniqid().'.com']);

    $tenant->refresh();

    expect($tenant->domains)->toHaveCount(2);

    cleanupTenant($tenant);
});

test('tenant can be updated', function () {
    $tenantId = 'update-'.uniqid();

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'Original Name',
        'email' => 'original@tenant.com',
        'plan' => 'trial',
    ]);

    $tenant->update([
        'name' => 'Updated Name',
        'plan' => 'premium',
    ]);

    $tenant->refresh();

    expect($tenant->name)->toBe('Updated Name')
        ->and($tenant->plan)->toBe('premium')
        ->and($tenant->email)->toBe('original@tenant.com');

    cleanupTenant($tenant);
});

test('tenant deletion removes tenant from database', function () {
    $tenantId = 'delete-'.uniqid();

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'Delete Tenant',
        'email' => 'delete@tenant.com',
    ]);

    // Verify tenant exists
    expect(Tenant::find($tenantId))->not->toBeNull();

    $tenant->delete();

    // Verify tenant is deleted
    expect(Tenant::find($tenantId))->toBeNull();
});

test('tenant deletion cascades to domains', function () {
    $tenantId = 'cascade-'.uniqid();

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'Cascade Tenant',
        'email' => 'cascade@tenant.com',
    ]);

    $tenant->domains()->create(['domain' => $tenantId.'.saas.test']);
    $tenant->domains()->create(['domain' => 'cascadedomain-'.uniqid().'.com']);

    expect($tenant->domains)->toHaveCount(2);

    $tenant->delete();

    $domains = \Stancl\Tenancy\Database\Models\Domain::where('tenant_id', $tenantId)->get();

    expect($domains)->toHaveCount(0);
});

test('tenant trial_ends_at is properly cast', function () {
    $tenantId = 'cast-'.uniqid();

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'Cast Tenant',
        'email' => 'cast@tenant.com',
        'trial_ends_at' => '2025-12-31 23:59:59',
    ]);

    expect($tenant->trial_ends_at)->toBeInstanceOf(Carbon::class)
        ->and($tenant->trial_ends_at->format('Y-m-d'))->toBe('2025-12-31');

    cleanupTenant($tenant);
});

test('tenant can store additional data via attributes', function () {
    $tenantId = 'attr-'.uniqid();

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'Attr Tenant',
        'email' => 'attr@tenant.com',
    ]);

    // Store additional data using setAttribute
    $tenant->setAttribute('custom_key', 'custom_value');
    $tenant->save();

    $tenant->refresh();

    // Access via getAttribute
    expect($tenant->getAttribute('custom_key'))->toBe('custom_value');

    cleanupTenant($tenant);
});
