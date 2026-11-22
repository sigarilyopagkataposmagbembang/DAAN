<?php

declare(strict_types=1);

namespace Daan\Services;

use Daan\Repositories\UserRepository;
use InvalidArgumentException;
use PDOException;

final class AuthService
{
    public function __construct(private readonly UserRepository $users)
    {
    }

    public function register(string $name, string $email, string $password): string
    {
        $name = trim($name);
        $email = strtolower(trim($email));

        if ($name === '' || mb_strlen($name) > 120) {
            throw new InvalidArgumentException('Enter a name of 1 to 120 characters.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            throw new InvalidArgumentException('Enter a valid email address.');
        }
        if (strlen($password) < 10 || strlen($password) > 4096) {
            throw new InvalidArgumentException('Your password must be at least 10 characters long.');
        }

        try {
            return $this->users->create($name, $email, password_hash($password, PASSWORD_DEFAULT));
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23505') {
                throw new InvalidArgumentException('An account with that email address already exists.', 0, $exception);
            }
            throw $exception;
        }
    }

    public function authenticate(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || strlen($password) > 4096) {
            throw new InvalidArgumentException('The email or password is incorrect.');
        }

        $user = $this->users->findByEmail($email);
        $isActive = $user !== null
            && in_array($user['is_active'], [true, 1, '1', 't', 'true'], true);
        if (!$isActive || !password_verify($password, (string) $user['password_hash'])) {
            throw new InvalidArgumentException('The email or password is incorrect.');
        }

        unset($user['password_hash']);
        return $user;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $parameters = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $parameters['path'],
                'domain' => $parameters['domain'],
                'secure' => $parameters['secure'],
                'httponly' => $parameters['httponly'],
                'samesite' => $parameters['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    }
}
