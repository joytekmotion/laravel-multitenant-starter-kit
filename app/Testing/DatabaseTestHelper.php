<?php

namespace App\Testing;

use Exception;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use PDO;
use RuntimeException;

/**
 * Database testing helper for MySQL parallel testing setup.
 * Provides utilities for database operations, validation, and cloning.
 */
class DatabaseTestHelper
{
    // Database name prefixes
    public const DB_PREFIX_TENANT_TEST = 'tenant_test_';

    public const DB_PREFIX_TENANT_TEMPLATE = 'tenant_template';

    public const DB_PREFIX_LARAVEL_TESTING = 'laravel_testing';

    // Validation constants
    public const MAX_DB_NAME_LENGTH = 64;

    public const VALID_DB_NAME_PATTERN = '/^[a-zA-Z0-9_-]+$/';

    public const VALID_TABLE_NAME_PATTERN = '/^[a-zA-Z0-9_]+$/';

    /**
     * Validate database name for security (prevent SQL injection)
     *
     * @throws InvalidArgumentException
     */
    public static function validateDatabaseName(string $name): void
    {
        if (! preg_match(self::VALID_DB_NAME_PATTERN, $name)) {
            throw new InvalidArgumentException("Invalid database name: {$name}");
        }
        if (strlen($name) > self::MAX_DB_NAME_LENGTH) {
            throw new InvalidArgumentException("Database name too long: {$name}");
        }
    }

    /**
     * Check if database name is valid without throwing
     */
    public static function isValidDatabaseName(string $name): bool
    {
        return preg_match(self::VALID_DB_NAME_PATTERN, $name) === 1
            && strlen($name) <= self::MAX_DB_NAME_LENGTH;
    }

    /**
     * Validate table name for security
     *
     * @throws InvalidArgumentException
     */
    public static function validateTableName(string $name): void
    {
        if (! preg_match(self::VALID_TABLE_NAME_PATTERN, $name)) {
            throw new InvalidArgumentException("Invalid table name: {$name}");
        }
    }

    /**
     * Check if table name is valid without throwing
     */
    public static function isValidTableName(string $name): bool
    {
        return preg_match(self::VALID_TABLE_NAME_PATTERN, $name) === 1;
    }

    /**
     * Get MySQL PDO connection without selecting a specific database.
     * Returns a fresh connection each time for test isolation.
     */
    public static function getMySQLPDO(): PDO
    {
        $host = Config::get('database.connections.mysql_testing.host', '127.0.0.1');
        $port = Config::get('database.connections.mysql_testing.port', '3306');
        $username = Config::get('database.connections.mysql_testing.username', 'root');
        $password = Config::get('database.connections.mysql_testing.password', '');

        return new PDO(
            "mysql:host={$host};port={$port}",
            $username,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    /**
     * Check if a MySQL database exists
     */
    public static function databaseExists(string $name): bool
    {
        try {
            $pdo = self::getMySQLPDO();
            $stmt = $pdo->prepare('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?');
            $stmt->execute([$name]);

            return $stmt->fetch() !== false;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Create a MySQL database if it doesn't exist
     *
     * @throws RuntimeException
     */
    public static function createDatabaseIfNotExists(string $name): void
    {
        self::validateDatabaseName($name);

        try {
            $pdo = self::getMySQLPDO();
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (Exception $e) {
            throw new RuntimeException("Failed to create database {$name}: ".$e->getMessage());
        }
    }

    /**
     * Drop a MySQL database if it exists.
     * Logs errors instead of throwing for cleanup operations.
     */
    public static function dropDatabaseIfExists(string $name): void
    {
        self::validateDatabaseName($name);

        try {
            $pdo = self::getMySQLPDO();
            $pdo->exec("DROP DATABASE IF EXISTS `{$name}`");
        } catch (Exception $e) {
            // Log the error instead of silent failure
            Log::warning('Failed to drop database', [
                'database' => $name,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Clone a MySQL database using mysqldump (preferred) or SQL-based copying (fallback).
     *
     * @throws RuntimeException
     */
    public static function cloneMySQLDatabase(string $source, string $target): void
    {
        self::validateDatabaseName($source);
        self::validateDatabaseName($target);

        try {
            // Drop target if exists
            self::dropDatabaseIfExists($target);

            // Create target database
            self::createDatabaseIfNotExists($target);

            // Try mysqldump first (faster)
            $success = self::cloneWithMySQLDump($source, $target);

            // If mysqldump fails, fall back to SQL-based copying
            if (! $success) {
                self::cloneWithSQL($source, $target);
            }
        } catch (Exception $e) {
            throw new RuntimeException("Failed to clone database from {$source} to {$target}: ".$e->getMessage());
        }
    }

    /**
     * Clone database using mysqldump command.
     * Uses MYSQL_PWD environment variable for secure password handling.
     *
     * @return bool True if successful, false if failed
     */
    private static function cloneWithMySQLDump(string $source, string $target): bool
    {
        $host = Config::get('database.connections.mysql_testing.host', '127.0.0.1');
        $port = Config::get('database.connections.mysql_testing.port', '3306');
        $username = Config::get('database.connections.mysql_testing.username', 'root');
        $password = Config::get('database.connections.mysql_testing.password', '');

        // Set password via environment variable (secure)
        $oldPwd = getenv('MYSQL_PWD');
        if ($password) {
            putenv('MYSQL_PWD='.$password);
        }

        // Capture stderr for debugging
        $stderrFile = tempnam(sys_get_temp_dir(), 'mysql_stderr_');

        try {
            // Build command without password on command line
            $dumpCmd = sprintf(
                'mysqldump -h %s -P %s -u %s %s 2>>%s | mysql -h %s -P %s -u %s %s 2>>%s',
                escapeshellarg($host),
                escapeshellarg($port),
                escapeshellarg($username),
                escapeshellarg($source),
                escapeshellarg($stderrFile),
                escapeshellarg($host),
                escapeshellarg($port),
                escapeshellarg($username),
                escapeshellarg($target),
                escapeshellarg($stderrFile)
            );

            exec($dumpCmd, $output, $returnCode);

            if ($returnCode !== 0) {
                // Log stderr for debugging
                $stderr = @file_get_contents($stderrFile);
                if ($stderr) {
                    Log::debug('mysqldump command failed', [
                        'source' => $source,
                        'target' => $target,
                        'stderr' => $stderr,
                        'return_code' => $returnCode,
                    ]);
                }

                return false;
            }

            return true;
        } finally {
            // Restore original MYSQL_PWD
            if ($oldPwd !== false) {
                putenv('MYSQL_PWD='.$oldPwd);
            } else {
                putenv('MYSQL_PWD');
            }
            // Clean up stderr file
            @unlink($stderrFile);
        }
    }

    /**
     * Clone database using SQL queries (fallback method).
     * Validates table names before use to prevent SQL injection.
     */
    private static function cloneWithSQL(string $source, string $target): void
    {
        $pdo = self::getMySQLPDO();

        // Get all tables from source
        $stmt = $pdo->prepare('SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ?');
        $stmt->execute([$source]);
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Copy each table
        foreach ($tables as $table) {
            // Validate table name before use
            if (! self::isValidTableName($table)) {
                Log::warning('Skipping invalid table name during clone', [
                    'table' => $table,
                    'source' => $source,
                    'target' => $target,
                ]);

                continue;
            }

            $pdo->exec("CREATE TABLE `{$target}`.`{$table}` LIKE `{$source}`.`{$table}`");
            $pdo->exec("INSERT INTO `{$target}`.`{$table}` SELECT * FROM `{$source}`.`{$table}`");
        }
    }

    /**
     * Get tenant test database name with optional test token
     */
    public static function getTenantDatabaseName(string $tenantId, string $token = ''): string
    {
        return self::DB_PREFIX_TENANT_TEST.$tenantId.($token ? '_'.$token : '');
    }

    /**
     * Get tenant template database name with optional test token
     */
    public static function getTenantTemplateDatabaseName(string $token = ''): string
    {
        return self::DB_PREFIX_TENANT_TEMPLATE.($token ? '_'.$token : '');
    }

    /**
     * Get central test database name with optional test token
     */
    public static function getCentralTestDatabaseName(string $token = ''): string
    {
        $baseDb = Config::get('database.connections.mysql_testing_central.database', self::DB_PREFIX_LARAVEL_TESTING);

        return $token ? "{$baseDb}_{$token}" : $baseDb;
    }
}
