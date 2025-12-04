<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->beforeEach(function () {
        // Clean up tenant database files before each test
        if (str_contains($this->name(), 'Tenancy')) {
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
        }
    })
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Get hash of all tenant migration files to detect changes
 */
function getTenantMigrationsHash(): string
{
    $files = glob(database_path('migrations/tenant/*.php'));
    sort($files); // Consistent ordering
    $content = '';
    foreach ($files as $file) {
        $content .= basename($file).filemtime($file).filesize($file);
    }

    return md5($content);
}

/**
 * Get the template database path
 */
function getTenantTemplatePath(): string
{
    return database_path('tenant_template.sqlite');
}

/**
 * Get the template hash file path
 */
function getTenantTemplateHashPath(): string
{
    return database_path('tenant_template.hash');
}

/**
 * Check if tenant template needs to be created or refreshed
 */
function ensureTenantTemplateExists(): void
{
    $templatePath = getTenantTemplatePath();
    $hashPath = getTenantTemplateHashPath();
    $currentHash = getTenantMigrationsHash();

    $needsRefresh = ! file_exists($templatePath)
        || ! file_exists($hashPath)
        || file_get_contents($hashPath) !== $currentHash;

    if ($needsRefresh) {
        // Create template by creating a temporary tenant and running migrations
        createTenantTemplate();
        file_put_contents($hashPath, $currentHash);
    }
}

/**
 * Create the tenant template database with all migrations applied
 */
function createTenantTemplate(): void
{
    $templatePath = getTenantTemplatePath();

    // Remove old template if exists
    if (file_exists($templatePath)) {
        unlink($templatePath);
    }

    // Create empty SQLite database
    touch($templatePath);

    // Configure a temporary connection to the template
    config(['database.connections.tenant_template' => [
        'driver' => 'sqlite',
        'database' => $templatePath,
        'prefix' => '',
        'foreign_key_constraints' => true,
    ]]);

    // Run tenant migrations on the template
    \Illuminate\Support\Facades\Artisan::call('migrate', [
        '--database' => 'tenant_template',
        '--path' => 'database/migrations/tenant',
        '--force' => true,
    ]);
}

/**
 * Create a tenant database by copying the template (fast!)
 */
function createTenantDatabaseFromTemplate(string $tenantId): void
{
    $templatePath = getTenantTemplatePath();
    $tenantDbPath = database_path("tenant_{$tenantId}");

    // Copy template to tenant database (very fast, ~1ms)
    copy($templatePath, $tenantDbPath);
}

function something()
{
    // ..
}

function createTenantWithDomain(?string $id = null, ?string $domain = null): \App\Models\Tenant
{
    $id = $id ?? 'tenant-'.uniqid();

    // Ensure template exists (only creates once, then cached)
    ensureTenantTemplateExists();

    // Create the tenant database from template (fast copy)
    createTenantDatabaseFromTemplate($id);

    // Create tenant record WITHOUT triggering the job pipeline
    // Use DB::table to avoid model events that trigger migrations
    \Illuminate\Support\Facades\DB::table('tenants')->insert([
        'id' => $id,
        'name' => "Tenant {$id}",
        'slug' => $id,
        'data' => null,
        'plan_id' => null,
        'trial_ends_at' => now()->addDays(14),
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Create the subdomain
    $domain = $domain ?? "{$id}.saas.test";
    \Illuminate\Support\Facades\DB::table('domains')->insert([
        'tenant_id' => $id,
        'domain' => $domain,
        'is_primary' => true,
        'is_verified' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Return the tenant model
    return \App\Models\Tenant::find($id);
}

function cleanupTenant(\App\Models\Tenant $tenant): void
{
    $tenantId = $tenant->id;

    if (tenancy()->initialized) {
        tenancy()->end();
    }

    // Delete domains
    \Illuminate\Support\Facades\DB::table('domains')->where('tenant_id', $tenantId)->delete();

    // Delete tenant record
    \Illuminate\Support\Facades\DB::table('tenants')->where('id', $tenantId)->delete();

    // Delete the tenant database file (no extension)
    $dbPath = database_path("tenant_{$tenantId}");
    if (file_exists($dbPath)) {
        @unlink($dbPath);
    }
}
