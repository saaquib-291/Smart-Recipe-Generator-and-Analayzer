<?php
/**
 * Database Connection Manager (PDO)
 * Supports MySQL (XAMPP) and SQLite fallback with automatic initialization.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../database/init.php';

class Database
{
    private static ?PDO $pdo = null;
    private static string $activeDriver = 'unknown';

    public static function getConnection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $mode = DB_DRIVER;

        if ($mode === 'mysql' || $mode === 'auto') {
            try {
                self::$pdo = self::connectMySQL();
                self::$activeDriver = 'mysql';
                ensureDatabaseInitialized(self::$pdo, 'mysql');
                return self::$pdo;
            } catch (Throwable $e) {
                if ($mode === 'mysql') {
                    throw new RuntimeException('MySQL connection failed: ' . $e->getMessage(), 0, $e);
                }
            }
        }

        self::$pdo = self::connectSQLite();
        self::$activeDriver = 'sqlite';
        ensureDatabaseInitialized(self::$pdo, 'sqlite');
        return self::$pdo;
    }

    public static function getActiveDriver(): string
    {
        if (self::$pdo === null) {
            self::getConnection();
        }
        return self::$activeDriver;
    }

    private static function connectMySQL(): PDO
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 2,
        ];

        $serverDsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
        $pdo = new PDO($serverDsn, DB_USER, DB_PASS, $options);
        $dbName = str_replace('`', '', DB_NAME);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$dbName}`");

        return $pdo;
    }

    private static function connectSQLite(): PDO
    {
        $dir = dirname(SQLITE_PATH);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $pdo = new PDO('sqlite:' . SQLITE_PATH, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        return $pdo;
    }
}

function jsonResponse(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

