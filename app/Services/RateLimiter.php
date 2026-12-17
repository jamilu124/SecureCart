<?php

final class RateLimiter
{
    private const IDENTIFIER_LIMIT = 5;
    private const IP_LIMIT = 20;
    private const WINDOW_MINUTES = 15;
    private const LOCK_TIMEOUT_SECONDS = 5;

    /**
     * Check whether an identifier or IP address is blocked.
     */
    public static function isBlocked(
        string $identifierHash,
        string $ipHash
    ): bool {
        self::validateHash($identifierHash);
        self::validateHash($ipHash);

        $db = Database::connect();

        return
            self::countIdentifierAttempts($db, $identifierHash)
                >= self::IDENTIFIER_LIMIT
            ||
            self::countIpAttempts($db, $ipHash)
                >= self::IP_LIMIT;
    }

    /**
     * Record a failed login attempt without exceeding either limit.
     * Named locks coordinate simultaneous requests.
     */
    public static function recordFailure(
        string $identifierHash,
        string $ipHash
    ): void {
        self::validateHash($identifierHash);
        self::validateHash($ipHash);

        $db = Database::connect();

        $lockNames = [
            self::lockName('identifier', $identifierHash),
            self::lockName('ip', $ipHash),
        ];

        // Acquire locks in a consistent order to avoid deadlocks.
        sort($lockNames, SORT_STRING);

        $acquiredLocks = [];

        try {
            foreach ($lockNames as $lockName) {
                $lockQuery = $db->prepare(
                    'SELECT GET_LOCK(:lock_name, :timeout)'
                );

                $lockQuery->execute([
                    'lock_name' => $lockName,
                    'timeout' => self::LOCK_TIMEOUT_SECONDS,
                ]);

                if ((int) $lockQuery->fetchColumn() !== 1) {
                    throw new RuntimeException(
                        'Unable to acquire login protection lock.'
                    );
                }

                $acquiredLocks[] = $lockName;
            }

            // Remove expired attempts from the tracking table.
            $db->exec(
                'DELETE FROM login_attempts
                 WHERE attempted_at < DATE_SUB(
                     CURRENT_TIMESTAMP,
                     INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE
                 )'
            );

            // Recheck limits while holding both locks.
            $identifierAttempts = self::countIdentifierAttempts(
                $db,
                $identifierHash
            );

            $ipAttempts = self::countIpAttempts(
                $db,
                $ipHash
            );

            // Do not record attempts beyond either limit.
            if (
                $identifierAttempts >= self::IDENTIFIER_LIMIT ||
                $ipAttempts >= self::IP_LIMIT
            ) {
                return;
            }

            $query = $db->prepare(
                "INSERT INTO login_attempts (
                    identifier_hash,
                    ip_hash
                ) VALUES (
                    :identifier,
                    :ip
                )"
            );

            $query->execute([
                'identifier' => $identifierHash,
                'ip' => $ipHash,
            ]);

        } finally {
            // Always release locks, including after an error.
            foreach (array_reverse($acquiredLocks) as $lockName) {
                try {
                    $releaseQuery = $db->prepare(
                        'SELECT RELEASE_LOCK(:lock_name)'
                    );

                    $releaseQuery->execute([
                        'lock_name' => $lockName,
                    ]);

                } catch (Throwable $exception) {
                    error_log(
                        '[SecureCart] Rate-limit lock release failed: ' .
                        $exception->getMessage()
                    );
                }
            }
        }
    }

    /**
     * Clear failed attempts for one identifier after successful login.
     * The shared IP attempt history is intentionally preserved.
     */
    public static function clearIdentifierAttempts(
        string $identifierHash
    ): void {
        self::validateHash($identifierHash);

        $db = Database::connect();

        $lockName = self::lockName(
            'identifier',
            $identifierHash
        );

        $lockQuery = $db->prepare(
            'SELECT GET_LOCK(:lock_name, :timeout)'
        );

        $lockQuery->execute([
            'lock_name' => $lockName,
            'timeout' => self::LOCK_TIMEOUT_SECONDS,
        ]);

        if ((int) $lockQuery->fetchColumn() !== 1) {
            throw new RuntimeException(
                'Unable to acquire account rate-limit lock.'
            );
        }

        try {
            $query = $db->prepare(
                "DELETE FROM login_attempts
                 WHERE identifier_hash = :identifier"
            );

            $query->execute([
                'identifier' => $identifierHash,
            ]);

        } finally {
            try {
                $releaseQuery = $db->prepare(
                    'SELECT RELEASE_LOCK(:lock_name)'
                );

                $releaseQuery->execute([
                    'lock_name' => $lockName,
                ]);

            } catch (Throwable $exception) {
                error_log(
                    '[SecureCart] Account rate-limit lock release failed: ' .
                    $exception->getMessage()
                );
            }
        }
    }

    /**
     * Count recent attempts for one identifier.
     */
    private static function countIdentifierAttempts(
        PDO $db,
        string $identifierHash
    ): int {
        $query = $db->prepare(
            'SELECT COUNT(*)
             FROM login_attempts
             WHERE identifier_hash = :identifier
             AND attempted_at >= DATE_SUB(
                 CURRENT_TIMESTAMP,
                 INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE
             )'
        );

        $query->execute([
            'identifier' => $identifierHash,
        ]);

        return (int) $query->fetchColumn();
    }

    /**
     * Count recent attempts for one IP address.
     */
    private static function countIpAttempts(
        PDO $db,
        string $ipHash
    ): int {
        $query = $db->prepare(
            'SELECT COUNT(*)
             FROM login_attempts
             WHERE ip_hash = :ip
             AND attempted_at >= DATE_SUB(
                 CURRENT_TIMESTAMP,
                 INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE
             )'
        );

        $query->execute([
            'ip' => $ipHash,
        ]);

        return (int) $query->fetchColumn();
    }

    /**
     * Generate a consistent database lock name.
     */
    private static function lockName(
        string $type,
        string $hash
    ): string {
        return 'sc_rl_' . substr(
            hash('sha256', $type . ':' . $hash),
            0,
            48
        );
    }

    /**
     * Validate the expected HMAC-SHA-256 hash format.
     */
    private static function validateHash(string $hash): void
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $hash)) {
            throw new InvalidArgumentException(
                'Invalid security hash format.'
            );
        }
    }

    private function __construct()
    {
    }
}
