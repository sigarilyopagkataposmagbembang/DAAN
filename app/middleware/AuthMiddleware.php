<?php

declare(strict_types=1);

namespace Daan\Middleware;

use Daan\Services\AuthService;

final class AuthMiddleware
{
    public static function requireRegisteredUser(): void
    {
        self::requireRole('registered_user');
    }

    public static function requireAdministrator(): void
    {
        self::requireRole('administrator');
    }

    public static function requireAnyRole(array $roles): void
    {
        $user = $_SESSION['user'] ?? null;
        if (!is_array($user)) {
            \flash('error', 'Please sign in to continue.');
            \redirect('/login');
        }
        if (!in_array($user['role'] ?? null, $roles, true)) {
            http_response_code(403);
            echo 'You do not have permission to access this page.';
            exit;
        }
    }

    public static function requireRole(string $role): void
    {
        $user = $_SESSION['user'] ?? null;
        if (!is_array($user)) {
            \flash('error', 'Please sign in to continue.');
            \redirect('/login');
        }

        if (($user['role'] ?? null) !== $role) {
            http_response_code(403);
            echo 'You do not have permission to access this page.';
            exit;
        }
    }

    public static function logout(): void
    {
        AuthService::logout();
    }
}
