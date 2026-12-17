<?php

final class Security
{
    /**
     * Generate a keyed SHA-256 hash.
     */
    public static function keyedHash(string $value): string
    {
        if ($value === '') {
            throw new InvalidArgumentException(
                'Cannot hash an empty value.'
            );
        }

        $key = getenv('APP_KEY');

        if (
            !is_string($key) ||
            strlen($key) !== 64 ||
            !ctype_xdigit($key)
        ) {
            throw new RuntimeException(
                'SecureCart application key is missing or invalid.'
            );
        }

        return hash_hmac('sha256', $value, hex2bin($key));
    }

    /**
     * Generate a hash for a login identifier.
     */
    public static function hashIdentifier(string $identifier): string
    {
        return self::keyedHash(
            'login-identifier:' . mb_strtolower(trim($identifier), 'UTF-8')
        );
    }

    /**
     * Generate a hash for an IP address.
     */
    public static function hashIpAddress(string $ipAddress): string
    {
        if (filter_var($ipAddress, FILTER_VALIDATE_IP) === false) {
            throw new InvalidArgumentException(
                'Invalid IP address.'
            );
        }

        return self::keyedHash('ip-address:' . $ipAddress);
    }

    private function __construct()
    {
    }
}
