<?php

declare(strict_types=1);

/**
 * SecureCart Admin Order Management
 */

// Only authenticated administrators may view this page.
if (
    !isset($currentUser) ||
    !is_array($currentUser) ||
    ($currentUser['role'] ?? null) !== 'admin'
) {
    http_response_code(403);
    exit('Access denied.');
}

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$baseUrl = rtrim(
    (string) ($appConfig['base_url'] ?? ''),
    '/'
);

$orders = isset($orders) && is_array($orders)
    ? $orders
    : [];

$statusLabels = [
    'pending' => 'Pending',
    'processing' => 'Processing',
    'shipped' => 'Shipped',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled',
];

$paymentLabels = [
    'unpaid' => 'Unpaid',
    'paid' => 'Paid',
    'failed' => 'Failed',
    'refunded' => 'Refunded',
];

$allowedNextStatuses = [
    'pending' => [
        'processing' => 'Processing',
        'cancelled' => 'Cancelled',
    ],
    'processing' => [
        'shipped' => 'Shipped',
    ],
    'shipped' => [
        'delivered' => 'Delivered',
    ],
    'delivered' => [],
    'cancelled' => [],
];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Manage Orders | SecureCart Admin</title>

    <link
        rel="stylesheet"
        href="<?= $escape($baseUrl) ?>/assets/css/auth.css?v=20261206"
    >

</head>

<body class="admin-orders-body">

<main class="admin-orders-container">

    <header class="admin-orders-header">

        <div>
            <span class="admin-orders-eyebrow">
                SECURECART ADMINISTRATION
            </span>

            <h1>Order Management</h1>

            <p>
                View and monitor customer orders.
            </p>
        </div>

        <a
            href="<?= $escape($baseUrl) ?>/admin/dashboard"
            class="admin-orders-back"
        >
            Back to Dashboard
        </a>

    </header>

    <?php if (isset($_GET['updated']) && $_GET['updated'] === '1'): ?>

        <p class="admin-order-update-message">
            Order status updated successfully.
        </p>

    <?php endif; ?>

    <?php if (
        isset($_GET['payment_updated']) &&
        $_GET['payment_updated'] === '1'
    ): ?>

        <p class="admin-order-update-message">
            Payment status updated successfully.
        </p>

    <?php endif; ?>

    <section class="admin-orders-card">

        <div class="admin-orders-card-heading">

            <div>
                <h2>Customer Orders</h2>

                <p>
                    Recent orders placed through SecureCart.
                </p>
            </div>

            <span class="admin-orders-count">
                <?= count($orders) ?> orders
            </span>

        </div>

        <?php if (empty($orders)): ?>

            <div class="admin-orders-empty">

                <div class="admin-orders-empty-icon">
                    📦
                </div>

                <h3>No orders found</h3>

                <p>
                    Customer orders will appear here when they
                    place purchases.
                </p>

            </div>

        <?php else: ?>

            <div class="admin-orders-table-wrapper">

                <table class="admin-orders-table">

                    <thead>

                        <tr>
                            <th>Order Number</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Order Status</th>
                            <th>Payment</th>
                            <th>Update Status</th>
                            <th>Payment Action</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($orders as $order): ?>

                            <?php
                            $status = (string) (
                                $order['status'] ?? 'pending'
                            );

                            $paymentStatus = (string) (
                                $order['payment_status'] ?? 'unpaid'
                            );

                            $createdAt = strtotime(
                                (string) ($order['created_at'] ?? '')
                            );

                            $statusLabel = $statusLabels[$status]
                                ?? 'Unknown';

                            $paymentLabel = $paymentLabels[$paymentStatus]
                                ?? 'Unknown';

                            $nextStatuses = $allowedNextStatuses[$status]
                                ?? [];

                            $canUpdatePayment = (
                                $paymentStatus === 'unpaid' &&
                                $status !== 'cancelled'
                            );
                            ?>

                            <tr>

                                <td>
                                    <strong class="admin-orders-number">
                                        <?= $escape($order['order_number'] ?? '') ?>
                                    </strong>
                                </td>

                                <td>
                                    <strong>
                                        <?= $escape($order['customer_name'] ?? 'Unknown') ?>
                                    </strong>

                                    <span class="admin-orders-email">
                                        <?= $escape($order['customer_email'] ?? '') ?>
                                    </span>
                                </td>

                                <td>
                                    <?= $createdAt !== false
                                        ? $escape(date('d M Y, H:i', $createdAt))
                                        : 'Unavailable'
                                    ?>
                                </td>

                                <td>
                                    <strong class="admin-orders-total">
                                        Rp<?= number_format(
                                            (float) ($order['total'] ?? 0),
                                            0,
                                            ',',
                                            '.'
                                        ) ?>
                                    </strong>
                                </td>

                                <td>
                                    <span class="admin-order-status admin-order-status-<?= $escape($status) ?>">
                                        <?= $escape($statusLabel) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="admin-order-payment admin-order-payment-<?= $escape($paymentStatus) ?>">
                                        <?= $escape($paymentLabel) ?>
                                    </span>
                                </td>

                                <td>

                                    <?php if (!empty($nextStatuses)): ?>

                                        <form
                                            method="POST"
                                            action="<?= $escape($baseUrl) ?>/admin/orders/update"
                                            class="admin-order-update-form"
                                        >

                                            <input
                                                type="hidden"
                                                name="_csrf_token"
                                                value="<?= $escape(Csrf::token()) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="order_id"
                                                value="<?= $escape($order['id'] ?? '') ?>"
                                            >

                                            <select
                                                name="status"
                                                required
                                            >

                                                <?php foreach ($nextStatuses as $value => $label): ?>

                                                    <option value="<?= $escape($value) ?>">
                                                        <?= $escape($label) ?>
                                                    </option>

                                                <?php endforeach; ?>

                                            </select>

                                            <button type="submit">
                                                Update
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span>Final status</span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <?php if ($canUpdatePayment): ?>

                                        <form
                                            method="POST"
                                            action="<?= $escape($baseUrl) ?>/admin/orders/payment-update"
                                            class="admin-order-update-form"
                                        >

                                            <input
                                                type="hidden"
                                                name="_csrf_token"
                                                value="<?= $escape(Csrf::token()) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="order_id"
                                                value="<?= $escape($order['id'] ?? '') ?>"
                                            >

                                            <select
                                                name="payment_status"
                                                required
                                            >

                                                <option value="paid">
                                                    Paid
                                                </option>

                                                <option value="failed">
                                                    Failed
                                                </option>

                                            </select>

                                            <button type="submit">
                                                Verify
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span>
                                            <?= $escape($paymentLabel) ?>
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

    <footer class="admin-orders-footer">
        SecureCart Administration &copy; <?= date('Y') ?>
    </footer>

</main>

</body>
</html>
