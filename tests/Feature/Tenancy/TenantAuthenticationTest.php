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

test('user can be created in tenant context', function () {
    $tenantId = 'register-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        $user = User::create([
            'name' => 'John Doe',
            'email' => 'john@register-tenant.com',
            'password' => bcrypt('password123'),
        ]);

        expect(User::count())->toBe(1)
            ->and(User::first()->email)->toBe('john@register-tenant.com')
            ->and($user->name)->toBe('John Doe');
    });

    cleanupTenant($tenant);
});

test('user can login in tenant context', function () {
    $tenantId = 'login-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        $user = User::create([
            'name' => 'Login User',
            'email' => 'login@tenant.com',
            'password' => bcrypt('password123'),
        ]);

        $this->actingAs($user);

        expect(auth()->check())->toBeTrue()
            ->and(auth()->user()->email)->toBe('login@tenant.com');
    });

    cleanupTenant($tenant);
});

test('user from tenant A cannot access tenant B', function () {
    $tenantAId = 'tenant-a-auth-'.uniqid();
    $tenantBId = 'tenant-b-auth-'.uniqid();

    $tenantA = createTenantWithDomain($tenantAId, $tenantAId.'.saas.test');
    $tenantB = createTenantWithDomain($tenantBId, $tenantBId.'.saas.test');

    // Create user in tenant A
    $tenantA->run(function () {
        User::create([
            'name' => 'User A',
            'email' => 'usera@tenanta.com',
            'password' => bcrypt('password123'),
        ]);
    });

    // Verify user doesn't exist in tenant B
    $tenantB->run(function () {
        $user = User::where('email', 'usera@tenanta.com')->first();

        expect($user)->toBeNull()
            ->and(User::count())->toBe(0);
    });

    cleanupTenant($tenantA);
    cleanupTenant($tenantB);
});

test('users in different tenants can have same primary key', function () {
    $tenant1Id = 'session1-'.uniqid();
    $tenant2Id = 'session2-'.uniqid();

    $tenant1 = createTenantWithDomain($tenant1Id, $tenant1Id.'.saas.test');
    $tenant2 = createTenantWithDomain($tenant2Id, $tenant2Id.'.saas.test');

    // Create user in tenant1
    $user1Id = $tenant1->run(function () {
        $user = User::create([
            'name' => 'Session User 1',
            'email' => 'session1@tenant.com',
            'password' => bcrypt('password123'),
        ]);

        return $user->id;
    });

    // Create user in tenant2
    $user2Id = $tenant2->run(function () {
        $user = User::create([
            'name' => 'Session User 2',
            'email' => 'session2@tenant.com',
            'password' => bcrypt('password123'),
        ]);

        return $user->id;
    });

    // Same ID in different databases (proves isolation)
    expect($user1Id)->toBe(1)
        ->and($user2Id)->toBe(1);

    cleanupTenant($tenant1);
    cleanupTenant($tenant2);
});

test('logout works in tenant context', function () {
    $tenantId = 'logout-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        $user = User::create([
            'name' => 'Logout User',
            'email' => 'logout@tenant.com',
            'password' => bcrypt('password123'),
        ]);

        $this->actingAs($user);
        expect(auth()->check())->toBeTrue();

        auth()->logout();

        expect(auth()->check())->toBeFalse();
    });

    cleanupTenant($tenant);
});

test('authentication works with user factory', function () {
    $tenantId = 'auth-factory-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        $user = User::factory()->create();

        $this->actingAs($user);

        expect(auth()->check())->toBeTrue()
            ->and(auth()->user()->id)->toBe($user->id);
    });

    cleanupTenant($tenant);
});

test('multiple users can exist in same tenant', function () {
    $tenantId = 'multi-user-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        User::factory()->count(5)->create();

        expect(User::count())->toBe(5);
    });

    cleanupTenant($tenant);
});
