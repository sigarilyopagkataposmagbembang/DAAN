<?php

declare(strict_types=1);

namespace Daan\Repositories;

use PDO;

final class UserRepository
{
    public function __construct(private readonly PDO $database)
    {
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->database->prepare(
            'SELECT id, name, email, password_hash, role, is_active FROM users WHERE lower(email) = lower(:email) LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        return is_array($user) ? $user : null;
    }

    public function findAll(): array
    {
        return $this->database->query(
            'SELECT id, name, email, role, is_active FROM users ORDER BY name'
        )->fetchAll();
    }

    public function create(string $name, string $email, string $passwordHash): string
    {
        $nameParts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $firstName = array_shift($nameParts) ?? '';
        $lastName = count($nameParts) > 0 ? array_pop($nameParts) : null;
        $middleName = count($nameParts) > 0 ? implode(' ', $nameParts) : null;

        $statement = $this->database->prepare(
            "INSERT INTO users (name, first_name, middle_name, last_name, email, password_hash, role)
             VALUES (:name, :first_name, :middle_name, :last_name, :email, :password_hash, 'registered_user')
             RETURNING id"
        );
        $statement->execute([
            'name' => $name,
            'first_name' => $firstName,
            'middle_name' => $middleName,
            'last_name' => $lastName,
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);

        return (string) $statement->fetchColumn();
    }
}
