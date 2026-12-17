<?php

// Only authenticated administrators may access this page.
if (
    !isset($currentUser) ||
    !is_array($currentUser) ||
    ($currentUser['role'] ?? null) !== 'admin'
) {
    http_response_code(403);
    exit('Access denied.');
}

// Safely escape all dynamic output.
$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$appName = $escape($appConfig['name'] ?? 'SecureCart');
$adminName = $escape($currentUser['name'] ?? 'Administrator');
$adminEmail = $escape($currentUser['email'] ?? '');
$baseUrl = rtrim((string) ($appConfig['base_url'] ?? ''), '/');
$baseUrl = $escape($baseUrl);
$csrfToken = $escape(Csrf::token());

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta
        name="description"
        content="SecureCart administrator management dashboard."
    >

    <title>Admin Dashboard | <?= $appName ?></title>

    <link
        rel="stylesheet"
        href="<?= $baseUrl ?>/assets/css/admin.css"
    >
</head>

<body>

    <div class="admin-layout">

        <aside class="admin-sidebar">

            <div class="sidebar-brand">
                <h2><?= $appName ?></h2>
                <span>ADMINISTRATION</span>
            </div>

            <nav class="sidebar-navigation" aria-label="Main navigation">

                <a href="#overview" class="nav-link active">
                    <span class="nav-icon">▦</span>
                    Dashboard
                </a>

                <a href="#management" class="nav-link">
                    <span class="nav-icon">▤</span>
                    Management
                </a>

                <a href="#account" class="nav-link">
                    <span class="nav-icon">◉</span>
                    Administrator Account
                </a>

            </nav>

            <div class="sidebar-footer">
                <span class="security-indicator"></span>
                Secure Administration
            </div>

        </aside>

        <main class="admin-main">

            <header class="admin-topbar">

                <div>
                    <p class="topbar-label">ADMINISTRATION</p>
                    <h1>Dashboard</h1>
                </div>

                <div class="admin-profile">
                    <div class="profile-avatar" aria-hidden="true">
                        <?= strtoupper(substr($adminName, 0, 1)) ?>
                    </div>

                    <div class="profile-details">
                        <strong><?= $adminName ?></strong>
                        <span>Administrator</span>
                    </div>
                </div>

            </header>

            <section class="welcome-section" id="overview">

                <div>
                    <p class="section-label">OVERVIEW</p>

                    <h2>Welcome back, <?= $adminName ?>!</h2>

                    <p>
                        Manage your SecureCart platform from one central
                        administration area.
                    </p>
                </div>

                <div class="welcome-badge">
                    <span class="security-indicator"></span>
                    Admin Access Active
                </div>

            </section>

            <section class="dashboard-grid" id="management">

                <article class="dashboard-card">

                    <div class="card-icon">▣</div>

                    <h3>Product Management</h3>

                    <p>
                        Manage product information, prices, descriptions
                        and availability.
                    </p>

                    <span class="feature-status">Coming soon</span>

                </article>

                <article class="dashboard-card">

                    <div class="card-icon">▥</div>

                    <h3>Inventory Management</h3>

                    <p>
                        Monitor stock quantities and record inventory
                        movements.
                    </p>

                    <span class="feature-status">Coming soon</span>

                </article>

                <article class="dashboard-card">

                    <div class="card-icon">♙</div>

                    <h3>Customer Management</h3>

                    <p>
                        View customer accounts and manage account status.
                    </p>

                    <span class="feature-status">Coming soon</span>

                </article>

                <article class="dashboard-card">

                    <div class="card-icon">▧</div>

                    <h3>Order Management</h3>

                    <p>
                        Review customer orders and manage order statuses.
                    </p>

                    <span class="feature-status">Coming soon</span>

                </article>

                <article class="dashboard-card">

                    <div class="card-icon">◈</div>

                    <h3>Security Activity Logs</h3>

                    <p>
                        Review important security events and administrator
                        activity.
                    </p>

                    <span class="feature-status">Coming soon</span>

                </article>

                <article class="dashboard-card">

                    <div class="card-icon">⚙</div>

                    <h3>System Settings</h3>

                    <p>
                        Manage application configuration and system
                        preferences.
                    </p>

                    <span class="feature-status">Coming soon</span>

                </article>

            </section>

            <section class="account-section" id="account">

                <div class="section-heading">
                    <div>
                        <p class="section-label">ACCOUNT INFORMATION</p>
                        <h2>Administrator Account</h2>
                    </div>
                </div>

                <div class="account-details">

                    <div class="account-item">
                        <span>Full name</span>
                        <strong><?= $adminName ?></strong>
                    </div>

                    <div class="account-item">
                        <span>Email address</span>
                        <strong><?= $adminEmail ?></strong>
                    </div>

                    <div class="account-item">
                        <span>Account role</span>
                        <strong>Administrator</strong>
                    </div>

                    <div class="account-item">
                        <span>Account status</span>
                        <strong class="active-status">Active</strong>
                    </div>

                </div>

            </section>

            <footer class="admin-footer">

                <p>
                    &copy; <?= date('Y') ?> <?= $appName ?>.
                    Secure E-Commerce Management System.
                </p>

                <form
                    method="POST"
                    action="<?= $baseUrl ?>/logout"
                >

                    <input
                        type="hidden"
                        name="_csrf_token"
                        value="<?= $csrfToken ?>"
                    >

                    <button type="submit" class="logout-button">
                        Secure Logout
                    </button>

                </form>

            </footer>

        </main>

    </div>

</body>
</html>
