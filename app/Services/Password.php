<?php

final class Password
{
    private const MAX_PASSWORD_BYTES = 128;

    private const ARGON_OPTIONS = [
        'memory_cost' => 65536,
        'time_cost' => 3,
        'threads' => 1,
    ];

    public static function hash(string $plainPassword): string
    {
        if (
            $plainPassword === '' ||
            strlen($plainPassword) > self::MAX_PASSWORD_BYTES
        ) {
            throw new InvalidArgumentException(
                'Password must not be empty or exceed 128 bytes.'
            );
        }

        $hash = password_hash(
            $plainPassword,
            PASSWORD_ARGON2ID,
            self::ARGON_OPTIONS
        );

        if ($hash === false) {
            throw new RuntimeException(
                'Password hashing failed.'
            );
        }

        return $hash;
    }

    public static function verify(
        string $plainPassword,
        string $storedHash
    ): bool {
        if (
            $plainPassword === '' ||
            strlen($plainPassword) > self::MAX_PASSWORD_BYTES ||
            $storedHash === ''
        ) {
            return false;
        }

        return password_verify($plainPassword, $storedHash);
    }

    public static function needsRehash(string $storedHash): bool
    {
        return password_needs_rehash(
            $storedHash,
            PASSWORD_ARGON2ID,
            self::ARGON_OPTIONS
        );
    }

    private function __construct()
    {
    }
}
