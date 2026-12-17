<?php

final class AuthMiddleware
{
    /**
     * Require an active, authenticated user.
     */
    public static function requireLogin(): array
    {
        self::ensureSessionIsActive();

        $user = self::loadCurrentUser();

        if ($user === null) {
            self::redirect('/login');
        }

        return $user;
    }

    /**
     * Prevent authenticated users from visiting guest-only pages.
     */
    public static function requireGuest(): void
{
    self::ensureSessionIsActive();

    $user = self::loadCurrentUser();

    if ($user !== null) {

        if ($user['role'] === 'admin') {
            self::redirect('/admin/dashboard');
        }

        if ($user['role'] === 'customer') {
            self::redirect('/dashboard');
        }

        self::destroyCurrentSession();

        self::redirect('/login');
    }
}

    /**
     * Require a specific role.
     */
    public static function requireRole(string $requiredRole): array
    {
        if (!in_array($requiredRole, ['customer', 'admin'], true)) {
            throw new InvalidArgumentException(
                'Invalid access role.'
            );
        }

        $user = self::requireLogin();

        if ($user['role'] !== $requiredRole) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');

            exit('Access denied.');
        }

        return $user;
    }

    /**
     * Retrieve the latest account information from the database.
     */
    private static function loadCurrentUser(): ?array
    {
        $sessionUser = $_SESSION['user'] ?? null;

        if (
            !is_array($sessionUser) ||
            !isset($sessionUser['id']) ||
            !is_int($sessionUser['id']) ||
            $sessionUser['id'] < 1
        ) {
            return null;
        }

        $db = Database::connect();

        $query = $db->prepare(
            "SELECT id, full_name, email, role, is_active
             FROM users
             WHERE id = :id
             LIMIT 1"
        );

        $query->execute([
            'id' => $sessionUser['id'],
        ]);

        $user = $query->fetch();

        // Reject missing, disabled or invalid accounts.
        if (
            !$user ||
            !(bool) $user['is_active'] ||
            !in_array($user['role'], ['customer', 'admin'], true)
        ) {
            self::destroyCurrentSession();

            return null;
        }

        // Refresh session information using trusted database values.
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];

        return $_SESSION['user'];
    }

    /**
     * Completely invalidate the current session.
     */
    private static function destroyCurrentSession(): void
    {
        $_SESSION = [];

        $cookie = session_get_cookie_params();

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

    /**
     * Redirect to a local application page.
     */
    private static function redirect(string $path): void
    {
        $appConfig = require dirname(__DIR__, 2) . '/config/app.php';

        header(
            'Location: ' . rtrim($appConfig['base_url'], '/') . $path,
            true,
            302
        );

        exit;
    }

    /**
     * Ensure that an active session exists.
     */
    private static function ensureSessionIsActive(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException(
                'An active session is required for authentication middleware.'
            );
        }
    }

    private function __construct()
    {
    }
}
