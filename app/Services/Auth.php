<?php

final class Auth
{
    private const MAX_PASSWORD_BYTES = 128;

    public static function register(
        string $fullName,
        string $email,
        string $password
    ): int {
        $fullName = trim($fullName);
        $email = strtolower(trim($email));

        if (
            $fullName === '' ||
            strlen($fullName) > 100 ||
            preg_match('/[\x00-\x1F\x7F]/', $fullName)
        ) {
            throw new InvalidArgumentException(
                'Please provide a valid full name.'
            );
        }

        if (
            strlen($email) > 255 ||
            filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            throw new InvalidArgumentException(
                'Please provide a valid email address.'
            );
        }

        if (
            strlen($password) < 12 ||
            strlen($password) > self::MAX_PASSWORD_BYTES
        ) {
            throw new InvalidArgumentException(
                'Password must contain between 12 and 128 bytes.'
            );
        }

        $passwordHash = Password::hash($password);
        $db = Database::connect();

        try {
            $db->beginTransaction();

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
                'full_name' => $fullName,
                'email' => $email,
                'password_hash' => $passwordHash,
            ]);

            $userId = (int) $db->lastInsertId();

            if ($userId < 1) {
                throw new RuntimeException(
                    'Unable to retrieve the new account ID.'
                );
            }

            ActivityLogger::log(
                'account.registered',
                'A new customer account was registered.',
                $userId
            );

            $db->commit();

            return $userId;

        } catch (Throwable $exception) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            if (
                $exception instanceof PDOException &&
                $exception->getCode() === '23000' &&
                (int) ($exception->errorInfo[1] ?? 0) === 1062
            ) {
                throw new InvalidArgumentException(
                    'Unable to create an account with these details.'
                );
            }

            throw $exception;
        }
    }

    public static function login(
        string $email,
        string $password
    ): bool {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException(
                'An active session is required.'
            );
        }

        $email = strtolower(trim($email));

        if (
            $email === '' ||
            strlen($email) > 255 ||
            filter_var($email, FILTER_VALIDATE_EMAIL) === false ||
            $password === '' ||
            strlen($password) > self::MAX_PASSWORD_BYTES
        ) {
            return false;
        }

        $identifierHash = Security::hashIdentifier($email);

        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';

        if (filter_var($ipAddress, FILTER_VALIDATE_IP) === false) {
            throw new RuntimeException(
                'Unable to determine the client IP address.'
            );
        }

        $ipHash = Security::hashIpAddress($ipAddress);

        // Check account and IP rate limits.
        if (RateLimiter::isBlocked($identifierHash, $ipHash)) {
            ActivityLogger::log(
                'login.rate_limited',
                'A login attempt was blocked by rate limiting.',
                null,
                'warning'
            );

            return false;
        }

        $db = Database::connect();

        $query = $db->prepare(
            "SELECT
                id,
                full_name,
                email,
                password_hash,
                role,
                is_active
             FROM users
             WHERE email = :email
             LIMIT 1"
        );

        $query->execute([
            'email' => $email,
        ]);

        $user = $query->fetch();

        // Verify the password and account status.
        if (
            !$user ||
            !(bool) $user['is_active'] ||
            !Password::verify($password, $user['password_hash'])
        ) {
            RateLimiter::recordFailure(
                $identifierHash,
                $ipHash
            );

            ActivityLogger::log(
                'login.failed',
                'A login attempt failed.',
                null,
                'warning'
            );

            return false;
        }

        // Reject unexpected account roles.
        if (!in_array($user['role'], ['customer', 'admin'], true)) {
            ActivityLogger::log(
                'login.failed',
                'An account with an invalid role attempted to log in.',
                null,
                'warning'
            );

            return false;
        }

        // Prevent session fixation.
        if (!session_regenerate_id(true)) {
            throw new RuntimeException(
                'Unable to refresh the session identifier.'
            );
        }

        // Update account information atomically.
        try {
            $db->beginTransaction();

            // Upgrade outdated password hashes automatically.
            if (Password::needsRehash($user['password_hash'])) {
                $newPasswordHash = Password::hash($password);

                $rehashQuery = $db->prepare(
                    "UPDATE users
                     SET password_hash = :password_hash
                     WHERE id = :id"
                );

                $rehashQuery->execute([
                    'password_hash' => $newPasswordHash,
                    'id' => (int) $user['id'],
                ]);
            }

            // Record the successful login time.
            $update = $db->prepare(
                "UPDATE users
                 SET last_login_at = CURRENT_TIMESTAMP
                 WHERE id = :id"
            );

            $update->execute([
                'id' => (int) $user['id'],
            ]);

            ActivityLogger::log(
                'login.success',
                'A user successfully logged in.',
                (int) $user['id']
            );

            $db->commit();

        } catch (Throwable $exception) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            throw $exception;
        }

        // Clear old failures without unnecessarily blocking login.
        try {
            RateLimiter::clearIdentifierAttempts(
                $identifierHash
            );

        } catch (Throwable $exception) {
            error_log(
                '[SecureCart] Failed to clear login attempts: ' .
                $exception->getMessage()
            );
        }

        // Establish the authenticated session.
        unset($_SESSION['_securecart_csrf_token']);

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];

        return true;
    }

    public static function logout(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $userId = $_SESSION['user']['id'] ?? null;

        // Log logout without preventing session cleanup.
        try {
            if (is_int($userId) && $userId > 0) {
                ActivityLogger::log(
                    'logout.success',
                    'A user successfully logged out.',
                    $userId
                );
            }

        } catch (Throwable $exception) {
            error_log(
                '[SecureCart] Logout activity logging failed: ' .
                $exception->getMessage()
            );
        }

        // Clear all session data.
        $_SESSION = [];

        $cookie = session_get_cookie_params();

        // Expire the session cookie.
        if (ini_get('session.use_cookies')) {
            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $cookie['path'],
                    'domain' => $cookie['domain'],
                    'secure' => $cookie['secure'],
                    'httponly' => $cookie['httponly'],
                    'samesite' => $cookie['samesite'] ?? 'Lax',
                ]
            );
        }

        session_destroy();
    }

    private function __construct()
    {
    }
}
