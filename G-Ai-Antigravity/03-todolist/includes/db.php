<?php
/**
 * TaskFlow PDO Database Connection
 *
 * Returns a shared PDO instance configured with utf8mb4, exceptions on errors,
 * associative fetch mode, and disabled emulated prepares for strict SQL binding.
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Get the singleton PDO connection.
 */
function get_pdo(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    load_env();

    $host    = (string) env('DB_HOST', '127.0.0.1');
    $port    = (string) env('DB_PORT', '3306');
    $dbName  = (string) env('DB_NAME', 'taskflow');
    $user    = (string) env('DB_USER', 'root');
    $pass    = (string) env('DB_PASS', '');
    $charset = (string) env('DB_CHARSET', 'utf8mb4');

    $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset={$charset}";

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        error_log('[TaskFlow DB Error] ' . $e->getMessage());
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "Database connection failed. Check your .env DB_* settings.\n");
            exit(1);
        }
        http_response_code(500);
        exit('Database connection error. Please check your configuration and ensure MySQL is running.');
    }

    return $pdo;
}
