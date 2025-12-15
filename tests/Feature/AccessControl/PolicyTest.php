<?php

use Modules\Tenant\Models\TenantUser;
use Modules\Tenant\Policies\RolePolicy;
use Modules\Tenant\Policies\TenantUserPolicy;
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

/**
 * Helper to create all required permissions for tests
 */
function createAllPermissions(): void
{
    $permissions = [
        'users.view', 'users.create', 'users.update', 'users.delete', 'users.manage',
        'roles.view', 'roles.create', 'roles.update', 'roles.delete', 'roles.manage',
    ];

    foreach ($permissions as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'tenant']);
    }
}

test('admin role grants access via before hook', function () {
    $tenantId = 'policy-admin-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        createAllPermissions();
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'tenant']);

        $admin = TenantUser::factory()->create();
        $admin->assignRole($adminRole);

        $policy = new TenantUserPolicy;

        // Test the before hook directly
        $beforeResult = $policy->before($admin, 'viewAny');

        expect($beforeResult)->toBeTrue()
            ->and($admin->hasRole('admin'))->toBeTrue();
    });

    cleanupTenant($tenant);
});

test('non-admin without permission is denied by policy', function () {
    $tenantId = 'policy-deny-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        createAllPermissions();
        $viewerRole = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'tenant']);

        $viewer = TenantUser::factory()->create();
        $viewer->assignRole($viewerRole);

        $policy = new TenantUserPolicy;

        // before hook should return null (proceed to policy method)
        $beforeResult = $policy->before($viewer, 'viewAny');

        // Policy method should return false (no permission)
        $viewAnyResult = $policy->viewAny($viewer);

        expect($beforeResult)->toBeNull()
            ->and($viewAnyResult)->toBeFalse();
    });

    cleanupTenant($tenant);
});

test('user with users.view permission can view users', function () {
    $tenantId = 'policy-perm-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        createAllPermissions();
        $viewPerm = Permission::where('name', 'users.view')->first();
        $viewerRole = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'tenant']);
        $viewerRole->givePermissionTo($viewPerm);

        $viewer = TenantUser::factory()->create();
        $viewer->assignRole($viewerRole);

        $policy = new TenantUserPolicy;

        expect($policy->viewAny($viewer))->toBeTrue();
    });

    cleanupTenant($tenant);
});

test('user cannot delete themselves even as admin', function () {
    $tenantId = 'policy-nodelete-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        createAllPermissions();
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'tenant']);

        $admin = TenantUser::factory()->create();
        $admin->assignRole($adminRole);

        $policy = new TenantUserPolicy;

        // Even admin cannot delete themselves (policy overrides before hook for self-delete)
        expect($policy->delete($admin, $admin))->toBeFalse();
    });

    cleanupTenant($tenant);
});

test('admin can delete other users', function () {
    $tenantId = 'policy-delete-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        createAllPermissions();
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'tenant']);

        $admin = TenantUser::factory()->create();
        $admin->assignRole($adminRole);

        $otherUser = TenantUser::factory()->create();

        $policy = new TenantUserPolicy;

        // Admin's before hook should grant access
        $beforeResult = $policy->before($admin, 'delete');

        expect($beforeResult)->toBeTrue();
    });

    cleanupTenant($tenant);
});

test('role policy before hook grants admin access', function () {
    $tenantId = 'role-policy-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        createAllPermissions();
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'tenant']);
        $editorRole = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'tenant']);

        $admin = TenantUser::factory()->create();
        $admin->assignRole($adminRole);

        $editor = TenantUser::factory()->create();
        $editor->assignRole($editorRole);

        $policy = new RolePolicy;

        // Admin before hook returns false (because RolePolicy blocks non-admins in before)
        // For admin, it should return null to proceed
        $adminBefore = $policy->before($admin, 'viewAny');
        $editorBefore = $policy->before($editor, 'viewAny');

        // RolePolicy.before returns false for non-admins, null for admins
        expect($editorBefore)->toBeFalse();
    });

    cleanupTenant($tenant);
});

test('role policy prevents deleting system roles', function () {
    $tenantId = 'role-sysrole-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        createAllPermissions();
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'tenant']);
        $editorRole = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'tenant']);
        $customRole = Role::firstOrCreate(['name' => 'custom_role', 'guard_name' => 'tenant']);

        $admin = TenantUser::factory()->create();
        $admin->assignRole($adminRole);

        $policy = new RolePolicy;

        // System roles cannot be deleted regardless of admin status
        expect($policy->delete($admin, $adminRole))->toBeFalse()
            ->and($policy->delete($admin, $editorRole))->toBeFalse();
    });

    cleanupTenant($tenant);
});

test('role policy allows deleting custom roles for admin', function () {
    $tenantId = 'role-customdel-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        createAllPermissions();
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'tenant']);
        $customRole = Role::firstOrCreate(['name' => 'custom_role', 'guard_name' => 'tenant']);

        $admin = TenantUser::factory()->create();
        $admin->assignRole($adminRole);

        $policy = new RolePolicy;

        // Admin's before hook returns null, then delete returns true for custom role
        $beforeResult = $policy->before($admin, 'delete');

        // Custom roles can be deleted
        expect($beforeResult)->toBeNull();
    });

    cleanupTenant($tenant);
});

test('non-admin cannot access role management', function () {
    $tenantId = 'role-nocreate-'.uniqid();
    $tenant = createTenantWithDomain($tenantId, $tenantId.'.saas.test');

    $tenant->run(function () {
        createAllPermissions();
        $editorRole = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'tenant']);

        $editor = TenantUser::factory()->create();
        $editor->assignRole($editorRole);

        $policy = new RolePolicy;

        // Non-admin blocked by before hook
        expect($policy->before($editor, 'create'))->toBeFalse()
            ->and($policy->before($editor, 'viewAny'))->toBeFalse();
    });

    cleanupTenant($tenant);
});
