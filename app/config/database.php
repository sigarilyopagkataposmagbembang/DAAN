<?php

declare(strict_types=1);

function database_connection(): PDO
{
    static $connection = null;
    $readEnvironment = static function (string $key, string $default = ''): string {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        return is_string($value) ? $value : $default;
    };

    if ($connection instanceof PDO) {
        return $connection;
    }

    $host = trim($readEnvironment('SUPABASE_DB_HOST'));
    $port = trim($readEnvironment('SUPABASE_DB_PORT', '5432'));
    $name = trim($readEnvironment('SUPABASE_DB_NAME', 'postgres'));
    $user = trim($readEnvironment('SUPABASE_DB_USER'));
    $password = $readEnvironment('SUPABASE_DB_PASSWORD');
    $sslmode = trim($readEnvironment('SUPABASE_DB_SSLMODE', 'verify-full'));

    if ($host === '' || $user === '' || $password === '') {
        throw new RuntimeException('Database configuration is incomplete. Set the Supabase database variables in .env.');
    }

    if (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
        throw new RuntimeException('Database configuration has an invalid port.');
    }

    $isLoopback = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    $allowedSslModes = $isLoopback
        ? ['disable', 'allow', 'prefer', 'require', 'verify-ca', 'verify-full']
        : ['require', 'verify-ca', 'verify-full'];
    if (
        strpbrk($host . $name, ";\r\n") !== false
        || !in_array($sslmode, $allowedSslModes, true)
    ) {
        throw new RuntimeException('Database configuration must use a supported SSL mode for remote connections.');
    }

    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
        $host,
        $port,
        $name,
        $sslmode
    );

    try {
        $connection = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
    } catch (Throwable $exception) {
        error_log('DAAN database connection failed: ' . $exception->getMessage());
        throw new RuntimeException('Unable to connect to the database. Verify the server settings and try again.', 0, $exception);
    }

    return $connection;
}
