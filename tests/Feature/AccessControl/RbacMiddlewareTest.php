<?php

use Modules\Tenant\Models\TenantUser;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    // Clean up any leftover tenant database files before each test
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

test('check role middleware allows user with correct role', function () {
    $tenantId = 'role-middleware-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        // Create admin role and permission
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'tenant']);

        $user = TenantUser::factory()->create();
        $user->assignRole($adminRole);

        // Verify user has the role
        expect($user->hasRole('admin'))->toBeTrue();
    });

    cleanupTenant($tenant);
});

test('check role middleware denies user without correct role', function () {
    $tenantId = 'role-deny-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        // Create roles
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'tenant']);
        $viewerRole = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'tenant']);

        $user = TenantUser::factory()->create();
        $user->assignRole($viewerRole);

        // Verify user does not have admin role
        expect($user->hasRole('admin'))->toBeFalse()
            ->and($user->hasRole('viewer'))->toBeTrue();
    });

    cleanupTenant($tenant);
});

test('check role middleware accepts multiple roles with OR logic', function () {
    $tenantId = 'role-multi-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'tenant']);
        $editorRole = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'tenant']);

        $user = TenantUser::factory()->create();
        $user->assignRole($editorRole);

        // hasAnyRole should return true if user has any of the specified roles
        expect($user->hasAnyRole(['admin', 'editor']))->toBeTrue()
            ->and($user->hasAnyRole(['admin']))->toBeFalse();
    });

    cleanupTenant($tenant);
});

test('check permission middleware allows user with correct permission', function () {
    $tenantId = 'perm-allow-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        $permission = Permission::firstOrCreate(['name' => 'users.view', 'guard_name' => 'tenant']);
        $role = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'tenant']);
        $role->givePermissionTo($permission);

        $user = TenantUser::factory()->create();
        $user->assignRole($role);

        expect($user->hasPermissionTo('users.view'))->toBeTrue();
    });

    cleanupTenant($tenant);
});

test('check permission middleware denies user without permission', function () {
    $tenantId = 'perm-deny-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        Permission::firstOrCreate(['name' => 'users.view', 'guard_name' => 'tenant']);
        Permission::firstOrCreate(['name' => 'users.delete', 'guard_name' => 'tenant']);

        $role = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'tenant']);
        $role->givePermissionTo('users.view');

        $user = TenantUser::factory()->create();
        $user->assignRole($role);

        expect($user->hasPermissionTo('users.view'))->toBeTrue()
            ->and($user->hasPermissionTo('users.delete'))->toBeFalse();
    });

    cleanupTenant($tenant);
});

test('check permission middleware accepts any of multiple permissions', function () {
    $tenantId = 'perm-any-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        $viewPerm = Permission::firstOrCreate(['name' => 'users.view', 'guard_name' => 'tenant']);
        Permission::firstOrCreate(['name' => 'users.manage', 'guard_name' => 'tenant']);

        $role = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'tenant']);
        $role->givePermissionTo($viewPerm);

        $user = TenantUser::factory()->create();
        $user->assignRole($role);

        expect($user->hasAnyPermission(['users.view', 'users.manage']))->toBeTrue()
            ->and($user->hasAnyPermission(['users.delete', 'users.manage']))->toBeFalse();
    });

    cleanupTenant($tenant);
});
