<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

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
        // Clean up tenant databases for MySQL testing
        if (config('database.default') === 'mysql_testing_central') {
            cleanupTestTenantDatabases();
        }

        // Clean up SQLite tenant database files for SQLite testing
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
 * Validate database name for security (prevent SQL injection)
 *
 * @throws InvalidArgumentException
 */
function validateDatabaseName(string $name): void
{
    if (! preg_match('/^[a-zA-Z0-9_-]+$/', $name)) {
        throw new InvalidArgumentException("Invalid database name: {$name}");
    }
    if (strlen($name) > 64) {
        throw new InvalidArgumentException("Database name too long: {$name}");
    }
}

/**
 * Get the parallel test token for database isolation
 */
function getTestToken(): string
{
    return env('TEST_TOKEN', '');
}

/**
 * Get hash of all central migration files to detect changes
 */
function getCentralMigrationsHash(): string
{
    return calculateMigrationsHash([
        database_path('migrations'),
    ]);
}

/**
 * Get hash of all tenant migration files to detect changes
 */
function getTenantMigrationsHash(): string
{
    return calculateMigrationsHash([
        base_path('Modules/Tenant/database/migrations/tenant'),
    ]);
}

/**
 * Calculate MD5 hash of migration files in given paths
 * Uses only filename and content (not modification time) for Git compatibility
 */
function calculateMigrationsHash(array $paths): string
{
    $content = '';
    foreach ($paths as $path) {
        if (! is_dir($path)) {
            continue;
        }
        $files = glob($path.'/*.php');
        sort($files); // Consistent ordering
        foreach ($files as $file) {
            $content .= basename($file).file_get_contents($file);
        }
    }

    return md5($content);
}

/**
 * Get migration hash cache file path
 */
function getMigrationHashCachePath(): string
{
    $dir = storage_path('framework/testing');
    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    return $dir.'/migration_hashes.json';
}

/**
 * Load migration hash cache
 */
function loadMigrationHashCache(): array
{
    $path = getMigrationHashCachePath();
    if (! file_exists($path)) {
        return [];
    }

    return json_decode(file_get_contents($path), true) ?? [];
}

/**
 * Save migration hash cache
 */
function saveMigrationHashCache(array $cache): void
{
    file_put_contents(getMigrationHashCachePath(), json_encode($cache, JSON_PRETTY_PRINT));
}

/**
 * Get tenant template database name with test token
 */
function getTenantTemplateDatabaseName(): string
{
    $token = getTestToken();

    return 'tenant_template'.($token ? '_'.$token : '');
}

/**
 * Get central test database name with test token
 */
function getCentralTestDatabaseName(): string
{
    return config('database.connections.mysql_testing_central.database', 'laravel_testing');
}

/**
 * Check if a MySQL database exists
 */
function databaseExists(string $name): bool
{
    try {
        $pdo = getMySQLPDO();
        $stmt = $pdo->prepare('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?');
        $stmt->execute([$name]);

        return $stmt->fetch() !== false;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Create a MySQL database if it doesn't exist
 */
function createDatabaseIfNotExists(string $name): void
{
    validateDatabaseName($name);

    try {
        $pdo = getMySQLPDO();
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    } catch (Exception $e) {
        throw new RuntimeException("Failed to create database {$name}: ".$e->getMessage());
    }
}

/**
 * Drop a MySQL database if it exists
 */
function dropDatabaseIfExists(string $name): void
{
    validateDatabaseName($name);

    try {
        $pdo = getMySQLPDO();
        $pdo->exec("DROP DATABASE IF EXISTS `{$name}`");
    } catch (Exception $e) {
        // Silently fail - database might not exist
    }
}

/**
 * Get MySQL PDO connection without selecting a specific database
 * Returns a fresh connection each time for test isolation
 */
function getMySQLPDO(): \PDO
{
    $host = config('database.connections.mysql_testing.host', '127.0.0.1');
    $port = config('database.connections.mysql_testing.port', '3306');
    $username = config('database.connections.mysql_testing.username', 'root');
    $password = config('database.connections.mysql_testing.password', '');

    return new \PDO(
        "mysql:host={$host};port={$port}",
        $username,
        $password,
        [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
    );
}

/**
 * Clone a MySQL database using mysqldump or SQL commands
 */
function cloneMySQLDatabase(string $source, string $target): void
{
    validateDatabaseName($source);
    validateDatabaseName($target);

    try {
        $pdo = getMySQLPDO();

        // Drop target if exists
        dropDatabaseIfExists($target);

        // Create target database
        createDatabaseIfNotExists($target);

        // Try mysqldump first (faster)
        $host = config('database.connections.mysql_testing.host', '127.0.0.1');
        $port = config('database.connections.mysql_testing.port', '3306');
        $username = config('database.connections.mysql_testing.username', 'root');
        $password = config('database.connections.mysql_testing.password', '');

        // Build command with proper escaping
        $dumpCmd = sprintf(
            'mysqldump -h%s -P%s -u%s %s %s 2>/dev/null | mysql -h%s -P%s -u%s %s %s 2>/dev/null',
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($username),
            $password ? '-p'.escapeshellarg($password) : '',
            escapeshellarg($source),
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($username),
            $password ? '-p'.escapeshellarg($password) : '',
            escapeshellarg($target)
        );

        exec($dumpCmd, $output, $returnCode);

        // If mysqldump fails, fall back to SQL-based copying
        if ($returnCode !== 0) {
            // Get all tables from source
            $stmt = $pdo->prepare('SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ?');
            $stmt->execute([$source]);
            $tables = $stmt->fetchAll(\PDO::FETCH_COLUMN);

            // Copy each table
            foreach ($tables as $table) {
                $pdo->exec("CREATE TABLE `{$target}`.`{$table}` LIKE `{$source}`.`{$table}`");
                $pdo->exec("INSERT INTO `{$target}`.`{$table}` SELECT * FROM `{$source}`.`{$table}`");
            }
        }
    } catch (Exception $e) {
        throw new RuntimeException("Failed to clone database from {$source} to {$target}: ".$e->getMessage());
    }
}

/**
 * Ensure tenant template database exists and is up to date (MySQL)
 */
function ensureTenantTemplateDatabaseExists(): void
{
    $lockFile = storage_path('framework/testing/.tenant_template.lock');
    $lockDir = dirname($lockFile);

    if (! is_dir($lockDir)) {
        mkdir($lockDir, 0755, true);
    }

    $fp = fopen($lockFile, 'c+');
    flock($fp, LOCK_EX);

    try {
        $templateDb = getTenantTemplateDatabaseName();
        $currentHash = getTenantMigrationsHash();
        $cache = loadMigrationHashCache();

        $needsRefresh = ! databaseExists($templateDb)
            || ! isset($cache['tenant'])
            || $cache['tenant'] !== $currentHash;

        if ($needsRefresh) {
            createTenantTemplateDatabase();
            $cache['tenant'] = $currentHash;
            saveMigrationHashCache($cache);
        }
    } finally {
        flock($fp, LOCK_UN);
        fclose($fp);
    }
}

/**
 * Create the tenant template database with all migrations applied (MySQL)
 */
function createTenantTemplateDatabase(): void
{
    $templateDb = getTenantTemplateDatabaseName();

    // Drop and recreate template database
    dropDatabaseIfExists($templateDb);
    createDatabaseIfNotExists($templateDb);

    // Temporarily configure connection to template database
    config(['database.connections.mysql_testing_tenant.database' => $templateDb]);

    // Run tenant migrations on the template
    Artisan::call('migrate', [
        '--database' => 'mysql_testing_tenant',
        '--path' => 'Modules/Tenant/database/migrations/tenant',
        '--realpath' => true,
        '--force' => true,
    ]);
}

/**
 * Get tenant database name with test token
 */
function getTenantDatabaseName(string $tenantId): string
{
    $token = getTestToken();

    return 'tenant_test_'.$tenantId.($token ? '_'.$token : '');
}

/**
 * Clean up test tenant databases after each test
 */
function cleanupTestTenantDatabases(): void
{
    try {
        $pdo = getMySQLPDO();
        $token = getTestToken();
        $pattern = 'tenant_test_%'.($token ? '_'.$token : '');

        $stmt = $pdo->prepare('SHOW DATABASES LIKE ?');
        $stmt->execute([$pattern]);
        $databases = $stmt->fetchAll(\PDO::FETCH_COLUMN);

        foreach ($databases as $db) {
            dropDatabaseIfExists($db);
        }
    } catch (Exception $e) {
        // Silently fail - cleanup is best effort
    }
}

/**
 * Get the template database path (SQLite version)
 */
function getTenantTemplatePath(): string
{
    return database_path('tenant_template.sqlite');
}

/**
 * Get the template hash file path (SQLite version)
 */
function getTenantTemplateHashPath(): string
{
    return database_path('tenant_template.hash');
}

/**
 * Check if tenant template needs to be created or refreshed (SQLite version)
 */
function ensureTenantTemplateExists(): void
{
    $lockFile = storage_path('framework/testing/.tenant_template.lock');
    $lockDir = dirname($lockFile);

    if (! is_dir($lockDir)) {
        mkdir($lockDir, 0755, true);
    }

    $fp = fopen($lockFile, 'c+');
    flock($fp, LOCK_EX);

    try {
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
    } finally {
        flock($fp, LOCK_UN);
        fclose($fp);
    }
}

/**
 * Create the tenant template database with all migrations applied (SQLite version)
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
    Artisan::call('migrate', [
        '--database' => 'tenant_template',
        '--path' => 'Modules/Tenant/database/migrations/tenant',
        '--realpath' => true,
        '--force' => true,
    ]);
}

/**
 * Create a tenant database by copying/cloning the template
 */
function createTenantDatabaseFromTemplate(string $tenantId): void
{
    if (config('database.default') === 'mysql_testing_central') {
        // MySQL version - use MySQL helper
        ensureTenantTemplateDatabaseExists();
        $templateDb = getTenantTemplateDatabaseName();
        $tenantDb = getTenantDatabaseName($tenantId);
        cloneMySQLDatabase($templateDb, $tenantDb);
    } else {
        // SQLite version
        ensureTenantTemplateExists();
        $templatePath = getTenantTemplatePath();
        $tenantDbPath = database_path("tenant_{$tenantId}");

        // Copy template to tenant database (very fast, ~1ms)
        copy($templatePath, $tenantDbPath);
    }
}

/**
 * Create a tenant with domain and isolated database
 */
function createTenantWithDomain(?string $id = null, ?string $domain = null): \Modules\Tenant\Models\Tenant
{
    $id = $id ?? 'tenant-'.uniqid();

    // Create tenant database from template
    createTenantDatabaseFromTemplate($id);

    // Create tenant record
    $tenant = \Modules\Tenant\Models\Tenant::create([
        'id' => $id,
        'name' => "Tenant {$id}",
        'slug' => $id,
        'is_active' => true,
        'trial_ends_at' => now()->addDays(14),
    ]);

    // Create the domain
    $domain = $domain ?? "{$id}.saas.test";
    $tenant->domains()->create(['domain' => $domain]);

    return $tenant;
}

/**
 * Clean up a single tenant and its database
 */
function cleanupTenant(\Modules\Tenant\Models\Tenant $tenant): void
{
    $tenantId = $tenant->id;

    if (tenancy()->initialized) {
        tenancy()->end();
    }

    // Delete domains
    DB::table('domains')->where('tenant_id', $tenantId)->delete();

    // Delete tenant record
    DB::table('tenants')->where('id', $tenantId)->delete();

    // Delete the tenant database
    if (config('database.default') === 'mysql_testing_central') {
        // MySQL: drop database
        $dbName = getTenantDatabaseName($tenantId);
        dropDatabaseIfExists($dbName);
    } else {
        // SQLite: delete file
        $dbPath = database_path("tenant_{$tenantId}");
        if (file_exists($dbPath)) {
            @unlink($dbPath);
        }
    }
}

/**
 * Test a Livewire component within tenant context
 */
function testLivewireInTenantContext(\Modules\Tenant\Models\Tenant $tenant, string $componentClass, callable $callback)
{
    tenancy()->initialize($tenant);
    try {
        return $callback(\Livewire\Livewire::test($componentClass));
    } finally {
        tenancy()->end();
    }
}

/**
 * Make an HTTP request to a tenant domain
 */
function tenantGet(\Modules\Tenant\Models\Tenant $tenant, string $uri, array $headers = [])
{
    $domain = $tenant->domains()->first()->domain;

    return test()->get("http://{$domain}{$uri}", $headers);
}

/**
 * Make a POST request to a tenant domain
 */
function tenantPost(\Modules\Tenant\Models\Tenant $tenant, string $uri, array $data = [], array $headers = [])
{
    $domain = $tenant->domains()->first()->domain;

    return test()->post("http://{$domain}{$uri}", $data, $headers);
}

/**
 * Make a JSON GET request to a tenant domain
 */
function tenantGetJson(\Modules\Tenant\Models\Tenant $tenant, string $uri, array $headers = [])
{
    $domain = $tenant->domains()->first()->domain;

    // Use call() with explicit server variables for proper host handling
    $response = test()->call(
        'GET',
        $uri,
        [],
        [],
        [],
        array_merge(test()->transformHeadersToServerVars($headers), [
            'HTTP_HOST' => $domain,
            'HTTP_ACCEPT' => 'application/json',
        ])
    );

    return $response;
}

/**
 * Make a JSON POST request to a tenant domain
 */
function tenantPostJson(\Modules\Tenant\Models\Tenant $tenant, string $uri, array $data = [], array $headers = [])
{
    $domain = $tenant->domains()->first()->domain;

    // Use call() with explicit server variables for proper host handling
    $response = test()->call(
        'POST',
        $uri,
        $data,
        [],
        [],
        array_merge(test()->transformHeadersToServerVars($headers), [
            'HTTP_HOST' => $domain,
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ]),
        json_encode($data)
    );

    return $response;
}
