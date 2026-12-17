
<?php
if (!isset($appConfig) || !is_array($appConfig)) {
    throw new RuntimeException('Application configuration is unavailable.');
}

$pageTitle = 'Login | SecureCart';
$csrfToken = Csrf::token();
$baseUrl = rtrim($appConfig['base_url'], '/');

function loginEscape(string $value): string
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
    <title><?= loginEscape($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= loginEscape($baseUrl) ?>/assets/css/auth.css">
</head>
<body>
    <main class="auth-container">
        <section class="auth-card">
            <a class="brand" href="<?= loginEscape($baseUrl) ?>">
                SecureCart
            </a>

            <h1>Welcome back</h1>
            <p class="auth-description">
                Log in to your SecureCart account.
            </p>

            <?php if (isset($_GET['registered']) && $_GET['registered'] === '1'): ?>
                <p class="success-message" role="status">
                    Your account has been created. You can now log in.
                </p>
            <?php endif; ?>

            <form action="<?= loginEscape($baseUrl) ?>/login" method="POST">
                <input
                    type="hidden"
                    name="_csrf_token"
                    value="<?= loginEscape($csrfToken) ?>"
                >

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
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="auth-button">
                    Log in
                </button>
            </form>

            <p class="auth-footer">
                Don't have an account?
                <a href="<?= loginEscape($baseUrl) ?>/register">Create an account</a>
            </p>
        </section>
    </main>
</body>
</html>
