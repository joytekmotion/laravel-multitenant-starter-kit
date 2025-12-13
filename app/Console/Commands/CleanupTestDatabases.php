<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PDO;

class CleanupTestDatabases extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:cleanup
                            {--dry-run : Preview databases that would be deleted without actually deleting them}
                            {--force : Skip confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up test databases, SQLite templates, and migration hash cache';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');
        $force = $this->option('force');

        $this->info('🔍 Scanning for test databases...');
        $this->newLine();

        // Get MySQL test databases
        $mysqlDatabases = $this->getMySQLTestDatabases();

        // Get SQLite test files
        $sqliteFiles = $this->getSQLiteTestFiles();

        // Get migration hash cache
        $hashCacheFile = storage_path('framework/testing/migration_hashes.json');
        $hasHashCache = file_exists($hashCacheFile);

        // Display what will be cleaned
        if (! empty($mysqlDatabases)) {
            $this->components->twoColumnDetail('<fg=yellow>MySQL Databases</>', count($mysqlDatabases).' found');
            $this->table(
                ['Database Name', 'Size'],
                collect($mysqlDatabases)->map(fn ($db) => [
                    $db['name'],
                    $this->formatBytes($db['size']),
                ])
            );
        } else {
            $this->components->info('No MySQL test databases found');
        }

        $this->newLine();

        if (! empty($sqliteFiles)) {
            $this->components->twoColumnDetail('<fg=yellow>SQLite Files</>', count($sqliteFiles).' found');
            $this->table(
                ['File Name', 'Size'],
                collect($sqliteFiles)->map(fn ($file) => [
                    basename($file['path']),
                    $this->formatBytes($file['size']),
                ])
            );
        } else {
            $this->components->info('No SQLite test files found');
        }

        $this->newLine();

        if ($hasHashCache) {
            $cacheSize = filesize($hashCacheFile);
            $this->components->twoColumnDetail(
                '<fg=yellow>Migration Hash Cache</>',
                $this->formatBytes($cacheSize)
            );
        } else {
            $this->components->info('No migration hash cache found');
        }

        $this->newLine();

        // Calculate totals
        $totalItems = count($mysqlDatabases) + count($sqliteFiles) + ($hasHashCache ? 1 : 0);
        $totalSize = collect($mysqlDatabases)->sum('size')
            + collect($sqliteFiles)->sum('size')
            + ($hasHashCache ? filesize($hashCacheFile) : 0);

        if ($totalItems === 0) {
            $this->components->info('✅ Nothing to clean up!');

            return self::SUCCESS;
        }

        $this->components->twoColumnDetail(
            '<fg=cyan>Total Items</>',
            '<fg=cyan>'.$totalItems.'</>'
        );
        $this->components->twoColumnDetail(
            '<fg=cyan>Total Size</>',
            '<fg=cyan>'.$this->formatBytes($totalSize).'</>'
        );

        $this->newLine();

        if ($isDryRun) {
            $this->components->warn('🔍 DRY RUN MODE - No changes will be made');

            return self::SUCCESS;
        }

        // Confirm deletion
        if (! $force && ! $this->confirm('Do you want to delete these items?', false)) {
            $this->components->info('❌ Cleanup cancelled');

            return self::SUCCESS;
        }

        // Perform cleanup
        $this->info('🧹 Cleaning up...');
        $this->newLine();

        $deletedMysql = $this->deleteMySQLDatabases($mysqlDatabases);
        $deletedSqlite = $this->deleteSQLiteFiles($sqliteFiles);
        $deletedCache = $hasHashCache ? $this->deleteHashCache($hashCacheFile) : 0;

        $this->newLine();
        $this->components->info('✅ Cleanup complete!');
        $this->components->twoColumnDetail('MySQL databases deleted', $deletedMysql);
        $this->components->twoColumnDetail('SQLite files deleted', $deletedSqlite);
        $this->components->twoColumnDetail('Cache files deleted', $deletedCache);

        return self::SUCCESS;
    }

    /**
     * Get MySQL test databases matching patterns
     */
    protected function getMySQLTestDatabases(): array
    {
        try {
            $pdo = $this->getMySQLConnection();
            if (! $pdo) {
                return [];
            }

            $databases = [];
            $patterns = [
                'laravel_testing%',
                'tenant_test_%',
                'tenant_template_%',
            ];

            foreach ($patterns as $pattern) {
                $stmt = $pdo->prepare('SHOW DATABASES LIKE ?');
                $stmt->execute([$pattern]);
                $results = $stmt->fetchAll(PDO::FETCH_COLUMN);

                foreach ($results as $dbName) {
                    $databases[] = [
                        'name' => $dbName,
                        'size' => $this->getDatabaseSize($pdo, $dbName),
                    ];
                }
            }

            return $databases;
        } catch (\Exception $e) {
            $this->components->error('Failed to connect to MySQL: '.$e->getMessage());

            return [];
        }
    }

    /**
     * Get SQLite test files
     */
    protected function getSQLiteTestFiles(): array
    {
        $files = [];
        $databasePath = database_path();

        // Find all tenant test SQLite files
        $patterns = [
            'tenant_*.sqlite',
            'tenant_template.sqlite',
            'tenant_template.hash',
        ];

        foreach ($patterns as $pattern) {
            $matches = glob($databasePath.'/'.$pattern);
            foreach ($matches as $file) {
                if (is_file($file)) {
                    $files[] = [
                        'path' => $file,
                        'size' => filesize($file),
                    ];
                }
            }
        }

        return $files;
    }

    /**
     * Delete MySQL databases
     */
    protected function deleteMySQLDatabases(array $databases): int
    {
        if (empty($databases)) {
            return 0;
        }

        $pdo = $this->getMySQLConnection();
        if (! $pdo) {
            return 0;
        }

        $count = 0;
        foreach ($databases as $db) {
            try {
                // Validate database name to prevent SQL injection
                $this->validateDatabaseName($db['name']);

                $pdo->exec('DROP DATABASE IF EXISTS `'.$db['name'].'`');
                $this->components->task('Deleted MySQL database: '.$db['name']);
                $count++;
            } catch (\Exception $e) {
                $this->components->error('Failed to delete '.$db['name'].': '.$e->getMessage());
            }
        }

        return $count;
    }

    /**
     * Delete SQLite files
     */
    protected function deleteSQLiteFiles(array $files): int
    {
        $count = 0;
        foreach ($files as $file) {
            if (unlink($file['path'])) {
                $this->components->task('Deleted SQLite file: '.basename($file['path']));
                $count++;
            } else {
                $this->components->error('Failed to delete: '.basename($file['path']));
            }
        }

        return $count;
    }

    /**
     * Delete migration hash cache
     */
    protected function deleteHashCache(string $path): int
    {
        if (unlink($path)) {
            $this->components->task('Deleted migration hash cache');

            return 1;
        }

        $this->components->error('Failed to delete migration hash cache');

        return 0;
    }

    /**
     * Get MySQL PDO connection
     */
    protected function getMySQLConnection(): ?PDO
    {
        try {
            $host = config('database.connections.mysql_testing.host', '127.0.0.1');
            $port = config('database.connections.mysql_testing.port', '3306');
            $username = config('database.connections.mysql_testing.username', 'root');
            $password = config('database.connections.mysql_testing.password', '');

            return new PDO(
                "mysql:host={$host};port={$port}",
                $username,
                $password,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get database size in bytes
     */
    protected function getDatabaseSize(PDO $pdo, string $dbName): int
    {
        try {
            $stmt = $pdo->prepare('
                SELECT SUM(data_length + index_length) as size
                FROM information_schema.TABLES
                WHERE table_schema = ?
            ');
            $stmt->execute([$dbName]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            return (int) ($result['size'] ?? 0);
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Format bytes to human-readable format
     */
    protected function formatBytes(int $bytes): string
    {
        if ($bytes === 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $power = floor(log($bytes, 1024));
        $power = min($power, count($units) - 1);

        return round($bytes / (1024 ** $power), 2).' '.$units[$power];
    }

    /**
     * Validate database name for security (prevent SQL injection)
     *
     * @throws \InvalidArgumentException
     */
    protected function validateDatabaseName(string $name): void
    {
        if (! preg_match('/^[a-zA-Z0-9_-]+$/', $name)) {
            throw new \InvalidArgumentException("Invalid database name: {$name}");
        }
        if (strlen($name) > 64) {
            throw new \InvalidArgumentException("Database name too long: {$name}");
        }
    }
}
