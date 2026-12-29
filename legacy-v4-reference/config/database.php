<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Local development defaults to MariaDB.
 * Set DB_CONNECTION=pgsql for Supabase PostgreSQL in production.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $driver = strtolower(getenv('DB_CONNECTION') ?: 'mysql');

    if ($driver === 'pgsql') {
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
            getenv('DB_HOST') ?: '',
            getenv('DB_PORT') ?: '5432',
            getenv('DB_NAME') ?: 'postgres',
            getenv('DB_SSLMODE') ?: 'require'
        );
    } elseif ($driver === 'mysql') {
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3306';
        $name = getenv('DB_NAME') ?: 'classroom_db';
        $socket = getenv('DB_SOCKET') ?: '';
        $dsn = $socket !== ''
            ? 'mysql:unix_socket=' . $socket . ';dbname=' . $name . ';charset=utf8mb4'
            : 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $name . ';charset=utf8mb4';
    } else {
        throw new RuntimeException('DB_CONNECTION harus mysql atau pgsql.');
    }

    $user = getenv('DB_USER') ?: ($driver === 'pgsql' ? 'postgres' : 'root');
    $password = getenv('DB_PASSWORD');
    if ($password === false) $password = getenv('DB_PASS') ?: '';

    try {
        $pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 8,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        error_log('[CLASSROOM DB][' . $driver . '] ' . $e->getMessage());
        throw new RuntimeException(
            'Koneksi database CLASSROOM gagal. Periksa DB_CONNECTION, host, port, nama database, user, password, dan SSL.',
            0,
            $e
        );
    }
}
