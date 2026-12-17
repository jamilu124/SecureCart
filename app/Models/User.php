<?php

final class User
{
    /**
     * Find a user by email address.
     */
    public static function findByEmail(string $email): ?array
    {
        $email = strtolower(trim($email));

        $db = Database::connect();

        $query = $db->prepare(
            "SELECT id, full_name, email, password_hash, role, is_active
             FROM users
             WHERE email = :email
             LIMIT 1"
        );

        $query->execute([
            'email' => $email,
        ]);

        $user = $query->fetch();

        return $user ?: null;
    }

    /**
     * Find a user by their database ID.
     */
    public static function findById(int $id): ?array
    {
        if ($id < 1) {
            return null;
        }

        $db = Database::connect();

        $query = $db->prepare(
            "SELECT id, full_name, email, role, is_active, created_at
             FROM users
             WHERE id = :id
             LIMIT 1"
        );

        $query->execute([
            'id' => $id,
        ]);

        $user = $query->fetch();

        return $user ?: null;
    }

    /**
     * Create a customer account.
     */
    public static function createCustomer(
        string $fullName,
        string $email,
        string $passwordHash
    ): int {
        $db = Database::connect();

        $query = $db->prepare(
            "INSERT INTO users (
                full_name,
                email,
                password_hash,
                role
            ) VALUES (
                :full_name,
                :email,
                :password_hash,
                'customer'
            )"
        );

        $query->execute([
            'full_name' => trim($fullName),
            'email' => strtolower(trim($email)),
            'password_hash' => $passwordHash,
        ]);

        return (int) $db->lastInsertId();
    }

    /**
     * Update the user's last successful login time.
     */
    public static function updateLastLogin(int $id): void
    {
        if ($id < 1) {
            throw new InvalidArgumentException(
                'Invalid user ID.'
            );
        }

        $db = Database::connect();

        $query = $db->prepare(
            "UPDATE users
             SET last_login_at = CURRENT_TIMESTAMP
             WHERE id = :id"
        );

        $query->execute([
            'id' => $id,
        ]);
    }

    private function __construct()
    {
    }
}
