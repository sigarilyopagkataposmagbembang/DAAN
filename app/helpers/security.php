<?php

declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
        throw new InvalidArgumentException('Redirect paths must be local application paths.');
    }

    header('Location: ' . $path, true, 303);
    exit;
}
