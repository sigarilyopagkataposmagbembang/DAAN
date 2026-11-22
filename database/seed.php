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
    $seedFiles = glob(__DIR__ . '/seeds/*.sql');
    if ($seedFiles === false) {
        throw new RuntimeException('Unable to discover database seed files.');
    }
    sort($seedFiles, SORT_STRING);
    $database = database_connection();

    foreach ($seedFiles as $file) {
        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new RuntimeException('Unable to read database seed: ' . basename($file));
        }
        $database->exec($sql);
        printf("Applied seed: %s\n", basename($file));
    }

    $demoPassword = password_hash('DAAN2026!', PASSWORD_DEFAULT);
    $demoAccounts = [
        ['name' => 'DAAN Learner', 'email' => 'student@daan.local', 'role' => 'registered_user'],
        ['name' => 'DAAN Administrator', 'email' => 'admin@daan.local', 'role' => 'administrator'],
        ['name' => 'DAAN Course Manager', 'email' => 'course@daan.local', 'role' => 'course_manager'],
        ['name' => 'DAAN Driving Instructor', 'email' => 'drive@daan.local', 'role' => 'driving_instructor'],
        ['name' => 'DAAN Mentor', 'email' => 'mentor@daan.local', 'role' => 'mentor'],
    ];

    $upsertAccount = $database->prepare(
        "INSERT INTO users (name, email, password_hash, role, is_active, email_verified_at)
         VALUES (:name, :email, :password_hash, :role, true, now())
         ON CONFLICT (lower(email)) DO UPDATE
         SET name = EXCLUDED.name,
             role = EXCLUDED.role,
             is_active = true,
             email_verified_at = COALESCE(users.email_verified_at, now()),
             updated_at = now()
         RETURNING email"
    );
    foreach ($demoAccounts as $account) {
        $upsertAccount->execute([
            'name' => $account['name'],
            'email' => $account['email'],
            'password_hash' => $demoPassword,
            'role' => $account['role'],
        ]);
    }
    printf("Created or refreshed 5 DAAN role demo accounts.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, 'Seeding failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
