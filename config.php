<?php

declare(strict_types=1);

function env_or_default(string $name, string $default = ''): string
{
    $value = getenv($name);
    if ($value !== false && $value !== '') {
        return trim((string) $value);
    }

    return $default;
}

define('APP_URL', rtrim(env_or_default('APP_URL', ''), '/'));
define('DB_HOST', env_or_default('DB_HOST', ''));
define('DB_PORT', (int) env_or_default('DB_PORT', '3306'));
define('DB_NAME', env_or_default('DB_NAME', ''));
define('DB_USER', env_or_default('DB_USER', ''));
define('DB_PASS', env_or_default('DB_PASS', ''));

/**
 * Create and reuse the PDO database connection.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (DB_HOST === '' || DB_NAME === '' || DB_USER === '') {
        throw new RuntimeException('Database environment variables (DB_HOST, DB_NAME, DB_USER) are not configured.');
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 10,
    ];

    $sslCa = env_or_default('DB_SSL_CA', '');
    if ($sslCa === '') {
        $defaultCa = __DIR__ . DIRECTORY_SEPARATOR . 'certs' . DIRECTORY_SEPARATOR . 'ca.pem';
        if (is_file($defaultCa)) {
            $sslCa = $defaultCa;
        }
    }
    if ($sslCa !== '' && is_file($sslCa) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
    }

    $pdo = new PDO(
        'mysql:host=' . DB_HOST
            . ';port=' . DB_PORT
            . ';dbname=' . DB_NAME
            . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        $options
    );

    return $pdo;
}

function access_id_storage_directory(): string
{
    return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'readpilot-private' . DIRECTORY_SEPARATOR . 'access-ids';
}
