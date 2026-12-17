<?php

final class Csrf
{
    private const SESSION_KEY = '_securecart_csrf_token';

    /**
     * Generate or retrieve the current CSRF token.
     */
    public static function token(): string
    {
        self::ensureSessionIsActive();

        if (
            !isset($_SESSION[self::SESSION_KEY]) ||
            !is_string($_SESSION[self::SESSION_KEY]) ||
            strlen($_SESSION[self::SESSION_KEY]) !== 64
        ) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * Verify a submitted CSRF token.
     */
    public static function verify($submittedToken): bool
    {
        self::ensureSessionIsActive();

        if (
            !is_string($submittedToken) ||
            $submittedToken === '' ||
            !isset($_SESSION[self::SESSION_KEY]) ||
            !is_string($_SESSION[self::SESSION_KEY])
        ) {
            return false;
        }

        return hash_equals(
            $_SESSION[self::SESSION_KEY],
            $submittedToken
        );
    }

    /**
     * Require an active PHP session.
     */
    private static function ensureSessionIsActive(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException(
                'An active session is required for CSRF protection.'
            );
        }
    }

    private function __construct()
    {
    }
}