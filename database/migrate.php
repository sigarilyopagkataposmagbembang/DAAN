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

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

try {
    $database = database_connection();
    $database->exec(
        'CREATE TABLE IF NOT EXISTS schema_migrations (
            migration varchar(255) PRIMARY KEY,
            checksum char(64) NOT NULL,
            applied_at timestamptz NOT NULL DEFAULT now()
        )'
    );

    $migrationFiles = glob(__DIR__ . '/migrations/*.sql');
    if ($migrationFiles === false) {
        throw new RuntimeException('Unable to discover database migration files.');
    }
    sort($migrationFiles, SORT_STRING);

    foreach ($migrationFiles as $file) {
        $name = basename($file);
        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new RuntimeException('Unable to read database migration: ' . $name);
        }
        $checksum = hash('sha256', $sql);
        $lookup = $database->prepare('SELECT checksum FROM schema_migrations WHERE migration = :migration');
        $lookup->execute(['migration' => $name]);
        $appliedChecksum = $lookup->fetchColumn();

        if (is_string($appliedChecksum)) {
            if (!hash_equals($appliedChecksum, $checksum)) {
                throw new RuntimeException('Applied migration has changed: ' . $name . '. Create a new migration instead.');
            }
            printf("Already applied: %s\n", $name);
            continue;
        }

        $database->beginTransaction();
        try {
            $database->exec($sql);
            $record = $database->prepare(
                'INSERT INTO schema_migrations (migration, checksum) VALUES (:migration, :checksum)'
            );
            $record->execute(['migration' => $name, 'checksum' => $checksum]);
            $database->commit();
        } catch (Throwable $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }
            throw $exception;
        }
        printf("Applied: %s\n", $name);
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'Migration failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
