<?php

final class AuthController
{
    public static function register(): void
    {
        self::requirePostRequest();
        self::verifyCsrf();

        $fullName = $_POST['full_name'] ?? null;
        $email = $_POST['email'] ?? null;
        $password = $_POST['password'] ?? null;
        $confirmPassword = $_POST['confirm_password'] ?? null;

        if (
            !is_string($fullName) ||
            !is_string($email) ||
            !is_string($password) ||
            !is_string($confirmPassword)
        ) {
            self::respond(400, 'Invalid registration data.');
        }

        if (!hash_equals($password, $confirmPassword)) {
            self::respond(422, 'Passwords do not match.');
        }

        try {
            Auth::register($fullName, $email, $password);

            self::redirect('/login?registered=1');

        } catch (InvalidArgumentException $exception) {
            self::respond(422, $exception->getMessage());

        } catch (Throwable $exception) {
            error_log(
                '[SecureCart] Registration error: ' .
                $exception->getMessage()
            );

            self::respond(
                500,
                'Registration could not be completed. Please try again later.'
            );
        }
    }

    public static function login(): void
    {
        self::requirePostRequest();
        self::verifyCsrf();

        $email = $_POST['email'] ?? null;
        $password = $_POST['password'] ?? null;

        if (!is_string($email) || !is_string($password)) {
            self::respond(400, 'Invalid login data.');
        }

        try {
            if (Auth::login($email, $password)) {

    $role = $_SESSION['user']['role'] ?? null;

    if ($role === 'admin') {
        self::redirect('/admin/dashboard');
    }

    if ($role === 'customer') {
        self::redirect('/dashboard');
    }

    // Reject unexpected account roles.
    Auth::logout();

    self::respond(
        403,
        'Your account does not have a valid access role.'
    );
}

            self::respond(
                401,
                'Invalid email or password, or login temporarily unavailable.'
            );

        } catch (Throwable $exception) {
            error_log(
                '[SecureCart] Login error: ' .
                $exception->getMessage()
            );

            self::respond(
                500,
                'Login could not be completed. Please try again later.'
            );
        }
    }

    public static function logout(): void
    {
        self::requirePostRequest();
        self::verifyCsrf();

        try {
            Auth::logout();

            self::redirect('/login');

        } catch (Throwable $exception) {
            error_log(
                '[SecureCart] Logout error: ' .
                $exception->getMessage()
            );

            self::respond(
                500,
                'Logout could not be completed. Please try again.'
            );
        }
    }

    private static function requirePostRequest(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');

            self::respond(405, 'Method not allowed.');
        }
    }

    private static function verifyCsrf(): void
    {
        $token = $_POST['_csrf_token'] ?? null;

        if (!Csrf::verify($token)) {
            self::respond(
                403,
                'Your security token is invalid or expired. Please refresh the page.'
            );
        }
    }

    private static function redirect(string $path): void
    {
        $appConfig = require dirname(__DIR__, 2) . '/config/app.php';

        header(
            'Location: ' . rtrim($appConfig['base_url'], '/') . $path,
            true,
            303
        );

        exit;
    }

    private static function respond(int $statusCode, string $message): void
    {
        http_response_code($statusCode);

        header('Content-Type: text/plain; charset=UTF-8');

        exit($message);
    }

    private function __construct()
    {
    }
}
