<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$autoload = $root . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
}

if (class_exists(\Dotenv\Dotenv::class)) {
    \Dotenv\Dotenv::createImmutable($root)->safeLoad();
}

require_once $root . '/app/config/database.php';

try {
    $connection = database_connection();
    $version = $connection->query('SELECT current_database(), version()')->fetch();
    printf(
        "Database connection successful: %s (%s)\n",
        $version['current_database'],
        strtok($version['version'], ' ')
    );
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
