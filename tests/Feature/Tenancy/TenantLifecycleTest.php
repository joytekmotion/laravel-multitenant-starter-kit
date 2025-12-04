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
        'slug' => $tenantId,
        'is_active' => true,
        'trial_ends_at' => $trialEndsAt,
    ]);

    expect($tenant->id)->toBe($tenantId)
        ->and($tenant->name)->toBe('Custom Tenant')
        ->and($tenant->slug)->toBe($tenantId)
        ->and($tenant->is_active)->toBeTrue()
        ->and($tenant->trial_ends_at)->toBeInstanceOf(Carbon::class)
        ->and($tenant->trial_ends_at->format('Y-m-d'))->toBe($trialEndsAt->format('Y-m-d'));

    cleanupTenant($tenant);
});

test('tenant database is configured correctly on creation', function () {
    $tenantId = 'auto-db-'.uniqid();

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'Auto DB Tenant',
        'slug' => $tenantId,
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
        'slug' => $tenantId,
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
        'slug' => $tenantId,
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
        'slug' => $tenantId,
        'is_active' => false,
    ]);

    $tenant->update([
        'name' => 'Updated Name',
        'is_active' => true,
    ]);

    $tenant->refresh();

    expect($tenant->name)->toBe('Updated Name')
        ->and($tenant->is_active)->toBeTrue()
        ->and($tenant->slug)->toBe($tenantId);

    cleanupTenant($tenant);
});

test('tenant deletion removes tenant from database', function () {
    $tenantId = 'delete-'.uniqid();

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'Delete Tenant',
        'slug' => $tenantId,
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
        'slug' => $tenantId,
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
        'slug' => $tenantId,
        'trial_ends_at' => '2025-12-31 23:59:59',
    ]);

    expect($tenant->trial_ends_at)->toBeInstanceOf(Carbon::class)
        ->and($tenant->trial_ends_at->format('Y-m-d'))->toBe('2025-12-31');

    cleanupTenant($tenant);
});

test('tenant can store additional data via data attribute', function () {
    $tenantId = 'attr-'.uniqid();

    $tenant = Tenant::create([
        'id' => $tenantId,
        'name' => 'Attr Tenant',
        'slug' => $tenantId,
        'data' => [
            'custom_key' => 'custom_value',
            'settings' => ['theme' => 'dark'],
        ],
    ]);

    $tenant->refresh();

    // Access via data attribute
    expect($tenant->data)->toBeArray()
        ->and($tenant->data['custom_key'])->toBe('custom_value')
        ->and($tenant->data['settings']['theme'])->toBe('dark');

    cleanupTenant($tenant);
});
