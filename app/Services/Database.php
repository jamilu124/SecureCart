<?php

/**
 * SecureCart Database Connection Manager
 *
 * Provides one reusable, securely configured PDO connection.
 */

final class Database
{
    private static ?PDO $connection = null;

    /**
     * Return the active database connection.
     */
    public static function connect(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $config = require dirname(__DIR__, 2)
            . '/config/database.php';

        // Validate the database configuration.
        if (
            !is_array($config) ||
            !isset(
                $config['driver'],
                $config['host'],
                $config['port'],
                $config['database'],
                $config['username'],
                $config['password'],
                $config['charset']
            )
        ) {
            throw new RuntimeException(
                'Database configuration is incomplete.'
            );
        }

        if (
            $config['driver'] !== 'mysql' ||
            !is_string($config['host']) ||
            !preg_match('/\A[a-zA-Z0-9.-]+\z/', $config['host']) ||
            !is_int($config['port']) ||
            $config['port'] < 1 ||
            $config['port'] > 65535 ||
            !is_string($config['database']) ||
            !preg_match('/\A[a-zA-Z0-9_]+\z/', $config['database']) ||
            !is_string($config['username']) ||
            $config['username'] === '' ||
            !is_string($config['password']) ||
            $config['password'] === '' ||
            !is_string($config['charset']) ||
            $config['charset'] !== 'utf8mb4'
        ) {
            throw new RuntimeException(
                'Database configuration contains invalid values.'
            );
        }

        // Build the database connection string.
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        // Enforce secure PDO defaults.
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_TIMEOUT => 5,
        ];

        try {
            self::$connection = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                $options
            );

            return self::$connection;

        } catch (PDOException $exception) {

            // Keep technical details in the server-side error log.
            error_log(
                '[SecureCart] Database connection failed: ' .
                $exception->getMessage()
            );

            // Never expose technical database details to visitors.
            throw new RuntimeException(
                'SecureCart could not connect to its database.'
            );
        }
    }

    /**
     * Prevent direct construction.
     */
    private function __construct()
    {
    }

    /**
     * Prevent cloning.
     */
    private function __clone()
    {
    }
}
