<?php

namespace Modules\Tenant\Database\Seeders;

use Illuminate\Database\Seeder;

class TenantDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Seed roles and permissions for each tenant
        $this->call([
            RolesAndPermissionsSeeder::class,
        ]);
    }
}
