<?php

namespace Modules\Tenant\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Default permissions organized by resource.
     */
    protected array $permissions = [
        'users' => ['view', 'create', 'update', 'delete', 'manage'],
        'roles' => ['view', 'create', 'update', 'delete', 'manage'],
        'settings' => ['view', 'update'],
        'reports' => ['view', 'create', 'export'],
        'dashboard' => ['view'],
    ];

    /**
     * Role definitions with their permissions.
     */
    protected array $roles = [
        'admin' => '*', // All permissions
        'editor' => [
            'users.view',
            'roles.view',
            'settings.view',
            'reports.view',
            'reports.create',
            'reports.export',
            'dashboard.view',
        ],
        'viewer' => [
            'users.view',
            'roles.view',
            'settings.view',
            'reports.view',
            'dashboard.view',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $allPermissions = [];
        foreach ($this->permissions as $resource => $actions) {
            foreach ($actions as $action) {
                $permissionName = "{$resource}.{$action}";
                Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'tenant']);
                $allPermissions[] = $permissionName;
            }
        }

        // Create roles and assign permissions
        foreach ($this->roles as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'tenant']);

            if ($rolePermissions === '*') {
                $role->syncPermissions($allPermissions);
            } else {
                $role->syncPermissions($rolePermissions);
            }
        }
    }
}
