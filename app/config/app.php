<?php

declare(strict_types=1);

return [
    'name' => 'DAAN',
    'environment' => $_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOL),
    'url' => rtrim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: 'http://localhost:8000'), '/'),
    'session_lifetime' => max(300, (int) ($_ENV['APP_SESSION_LIFETIME'] ?? getenv('APP_SESSION_LIFETIME') ?: 1800)),
];
