<?php
if (!isset($appConfig) || !is_array($appConfig)) {
    throw new RuntimeException('Application configuration is unavailable.');
}

$pageTitle = 'Create Account | SecureCart';

$csrfToken = Csrf::token();

$baseUrl = rtrim($appConfig['base_url'], '/');

function registerEscape(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= registerEscape($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= registerEscape($baseUrl) ?>/assets/css/auth.css">
</head>
<body>
    <main class="auth-container">
        <section class="auth-card">
            <a class="brand" href="<?= registerEscape($baseUrl) ?>">
                SecureCart
            </a>

            <h1>Create your account</h1>
            <p class="auth-description">
                Join SecureCart and enjoy a secure shopping experience.
            </p>

            <form action="<?= registerEscape($baseUrl) ?>/register" method="POST">
                <input
                    type="hidden"
                    name="_csrf_token"
                    value="<?= registerEscape($csrfToken) ?>"
                >

                <div class="form-group">
                    <label for="full_name">Full name</label>
                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        maxlength="100"
                        autocomplete="name"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="email">Email address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="255"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="12"
                        maxlength="128"
                        autocomplete="new-password"
                        required
                    >
                    <small>Use at least 12 characters.</small>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm password</label>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        minlength="12"
                        maxlength="128"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <button type="submit" class="auth-button">
                    Create account
                </button>
            </form>

            <p class="auth-footer">
                Already have an account?
                <a href="<?= registerEscape($baseUrl) ?>/login">Log in</a>
            </p>
        </section>
    </main>
</body>
</html>
