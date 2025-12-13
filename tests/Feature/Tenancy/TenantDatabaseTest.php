<?php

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

test('database uses correct naming prefix', function () {
    $tenantId = 'prefix-'.uniqid();
    $tenant = createTenantWithDomain($tenantId);

    $databaseName = $tenant->database()->getName();

    expect($databaseName)->toBe('tenant_'.$tenantId)
        ->and($databaseName)->toStartWith('tenant_');

    cleanupTenant($tenant);
});

test('database is isolated from central database', function () {
    $tenant = createTenantWithDomain('isolated-'.uniqid());

    tenancy()->initialize($tenant);

    $tenantConnection = app('db')->connection()->getName();
    expect($tenantConnection)->toBe('tenant');

    tenancy()->end();

    $centralConnection = app('db')->connection()->getName();
    expect($centralConnection)->not->toBe('tenant');

    cleanupTenant($tenant);
});

test('data in one tenant is not visible to another tenant', function () {
    $tenant1 = createTenantWithDomain('tenant1-'.uniqid());
    $tenant2 = createTenantWithDomain('tenant2-'.uniqid());

    // Create user in tenant1
    $tenant1->run(function () {
        User::create([
            'name' => 'Tenant 1 User',
            'email' => 'user@tenant1.com',
            'password' => bcrypt('password'),
        ]);
    });

    // Verify user exists in tenant1
    $tenant1->run(function () {
        $users = User::all();
        expect($users)->toHaveCount(1)
            ->and($users->first()->email)->toBe('user@tenant1.com');
    });

    // Verify user does not exist in tenant2
    $tenant2->run(function () {
        $users = User::all();
        expect($users)->toHaveCount(0);
    });

    cleanupTenant($tenant1);
    cleanupTenant($tenant2);
});

test('migrations run on tenant database (users table exists)', function () {
    $tenant = createTenantWithDomain('migration-'.uniqid());

    $tenant->run(function () {
        expect(\Illuminate\Support\Facades\Schema::hasTable('users'))->toBeTrue()
            ->and(\Illuminate\Support\Facades\Schema::hasColumn('users', 'id'))->toBeTrue()
            ->and(\Illuminate\Support\Facades\Schema::hasColumn('users', 'name'))->toBeTrue()
            ->and(\Illuminate\Support\Facades\Schema::hasColumn('users', 'email'))->toBeTrue();
    });

    cleanupTenant($tenant);
});

test('user created in tenant A is not visible in tenant B', function () {
    $tenantA = createTenantWithDomain('tenant-a-'.uniqid());
    $tenantB = createTenantWithDomain('tenant-b-'.uniqid());

    // Create user in tenant A
    $tenantA->run(function () {
        User::create([
            'name' => 'Alice',
            'email' => 'alice@tenanta.com',
            'password' => bcrypt('password'),
        ]);
    });

    // Create user in tenant B
    $tenantB->run(function () {
        User::create([
            'name' => 'Bob',
            'email' => 'bob@tenantb.com',
            'password' => bcrypt('password'),
        ]);
    });

    // Verify tenant A has only Alice
    $tenantA->run(function () {
        $users = User::all();
        expect($users)->toHaveCount(1)
            ->and($users->first()->name)->toBe('Alice');
    });

    // Verify tenant B has only Bob
    $tenantB->run(function () {
        $users = User::all();
        expect($users)->toHaveCount(1)
            ->and($users->first()->name)->toBe('Bob');
    });

    cleanupTenant($tenantA);
    cleanupTenant($tenantB);
});

test('central database tables remain separate', function () {
    $tenant = createTenantWithDomain('separate-'.uniqid());

    // Central database should have tenants table
    $centralConnection = config('tenancy.database.central_connection');
    expect(\Illuminate\Support\Facades\Schema::connection($centralConnection)->hasTable('tenants'))->toBeTrue()
        ->and(\Illuminate\Support\Facades\Schema::connection($centralConnection)->hasTable('domains'))->toBeTrue();

    // Tenant database should not have tenants table
    $tenant->run(function () {
        expect(\Illuminate\Support\Facades\Schema::hasTable('tenants'))->toBeFalse()
            ->and(\Illuminate\Support\Facades\Schema::hasTable('domains'))->toBeFalse()
            ->and(\Illuminate\Support\Facades\Schema::hasTable('users'))->toBeTrue();
    });

    cleanupTenant($tenant);
});

test('switching tenancy context changes database connection', function () {
    $tenant1 = createTenantWithDomain('switch1-'.uniqid());
    $tenant2 = createTenantWithDomain('switch2-'.uniqid());

    tenancy()->initialize($tenant1);
    $connection1 = app('db')->connection()->getName();
    expect($connection1)->toBe('tenant');

    tenancy()->end();

    tenancy()->initialize($tenant2);
    $connection2 = app('db')->connection()->getName();
    expect($connection2)->toBe('tenant');

    tenancy()->end();

    cleanupTenant($tenant1);
    cleanupTenant($tenant2);
});
