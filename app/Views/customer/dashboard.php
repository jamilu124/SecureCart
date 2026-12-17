<?php

declare(strict_types=1);

/**
 * SecureCart Customer Dashboard
 */

if (
    !isset($appConfig, $currentUser) ||
    !is_array($appConfig) ||
    !is_array($currentUser) ||
    ($currentUser['role'] ?? null) !== 'customer'
) {
    http_response_code(403);
    exit('Access denied.');
}

$pageTitle = 'Customer Dashboard | SecureCart';

$baseUrl = rtrim(
    (string) ($appConfig['base_url'] ?? ''),
    '/'
);

$csrfToken = Csrf::token();

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$customerName = (string) ($currentUser['name'] ?? 'Customer');
$customerEmail = (string) ($currentUser['email'] ?? '');

$firstName = explode(' ', trim($customerName))[0] ?? 'Customer';
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="description"
        content="Manage your SecureCart customer account and shopping activities."
    >

    <title><?= $escape($pageTitle) ?></title>

    <link
        rel="stylesheet"
        href="<?= $escape($baseUrl) ?>/assets/css/auth.css?v=20261205"
    >

</head>

<body class="customer-dashboard-body">

<header class="dashboard-header">

    <div class="dashboard-header-inner">

        <a
            href="<?= $escape($baseUrl) ?>/dashboard"
            class="dashboard-brand"
        >
            SecureCart
        </a>

        <nav class="dashboard-navigation">

            <a href="<?= $escape($baseUrl) ?>/shop">
                Shop
            </a>

            <a href="<?= $escape($baseUrl) ?>/cart">
                My Cart
            </a>

            <a href="#account">
                My Account
            </a>

            <form
                action="<?= $escape($baseUrl) ?>/logout"
                method="POST"
                class="dashboard-logout-form"
            >

                <input
                    type="hidden"
                    name="_csrf_token"
                    value="<?= $escape($csrfToken) ?>"
                >

                <button
                    type="submit"
                    class="dashboard-logout-button"
                >
                    Logout
                </button>

            </form>

        </nav>

    </div>

</header>

<main class="customer-dashboard-container">

    <!-- Welcome Section -->

    <section class="dashboard-welcome">

        <div class="dashboard-welcome-content">

            <span class="dashboard-welcome-label">
                CUSTOMER DASHBOARD
            </span>

            <h1>
                Welcome back, <?= $escape($firstName) ?>!
            </h1>

            <p>
                Welcome to SecureCart. Discover products,
                manage your shopping cart and enjoy free delivery
                on every order.
            </p>

            <a
                href="<?= $escape($baseUrl) ?>/shop"
                class="dashboard-shop-button"
            >
                Start Shopping
            </a>

        </div>

        <div
            class="dashboard-welcome-decoration"
            aria-hidden="true"
        >
            <span>SC</span>
        </div>

    </section>

    <!-- Shopping Shortcuts -->

    <section class="dashboard-section">

        <div class="dashboard-section-heading">

            <div>
                <h2>My Shopping</h2>

                <p>
                    Everything you need to manage your shopping.
                </p>
            </div>

        </div>

        <div class="dashboard-shortcuts">

            <a
                href="<?= $escape($baseUrl) ?>/shop"
                class="dashboard-shortcut-card"
            >

                <span class="dashboard-shortcut-icon">
                    🛍️
                </span>

                <h3>Shop Products</h3>

                <p>
                    Browse available products and discover
                    something you like.
                </p>

                <span class="dashboard-shortcut-link">
                    Explore Shop →
                </span>

            </a>

            <a
                href="<?= $escape($baseUrl) ?>/cart"
                class="dashboard-shortcut-card"
            >

                <span class="dashboard-shortcut-icon">
                    🛒
                </span>

                <h3>My Shopping Cart</h3>

                <p>
                    View selected products, update quantities
                    and proceed to checkout.
                </p>

                <span class="dashboard-shortcut-link">
                    Open Cart →
                </span>

            </a>

            <a
                href="<?= $escape($baseUrl) ?>/checkout"
                class="dashboard-shortcut-card"
            >

                <span class="dashboard-shortcut-icon">
                    💳
                </span>

                <h3>Checkout</h3>

                <p>
                    Provide your delivery information and
                    complete your order.
                </p>

                <span class="dashboard-shortcut-link">
                    Go to Checkout →
                </span>

            </a>

            <a
    href="<?= $escape($baseUrl) ?>/orders"
    class="dashboard-shortcut-card"
>

    <span class="dashboard-shortcut-icon">
        📦
    </span>

    <h3>My Orders</h3>

    <p>
        View your previous purchases and track
        your order status.
    </p>

    <span class="dashboard-shortcut-link">
        View My Orders →
    </span>

</a>

    </section>

    <!-- Account Information -->

    <section
        class="dashboard-account-section"
        id="account"
    >

        <div class="dashboard-section-heading">

            <div>
                <h2>My Account</h2>

                <p>
                    Your SecureCart account information.
                </p>
            </div>

        </div>

        <div class="dashboard-account-card">

            <div class="dashboard-account-row">

                <span>Full name</span>

                <strong>
                    <?= $escape($customerName) ?>
                </strong>

            </div>

            <div class="dashboard-account-row">

                <span>Email address</span>

                <strong>
                    <?= $escape($customerEmail) ?>
                </strong>

            </div>

            <div class="dashboard-account-row">

                <span>Account type</span>

                <strong>Customer</strong>

            </div>

            <div class="dashboard-account-row">

                <span>Delivery benefit</span>

                <strong class="dashboard-free-delivery">
                    Free Delivery
                </strong>

            </div>

        </div>

    </section>

    <!-- Customer Support Notice -->

    <section class="dashboard-help-section">

        <h2>Shopping with SecureCart</h2>

        <p>
            Enjoy a simple shopping experience with secure
            account access and free delivery on every order.
        </p>

        <a href="<?= $escape($baseUrl) ?>/shop">
            Continue Shopping →
        </a>

    </section>

</main>

<footer class="dashboard-footer">

    <p>
        &copy; <?= date('Y') ?> SecureCart.
        All rights reserved.
    </p>

</footer>

</body>
</html>
