<?php

declare(strict_types=1);

/**
 * SecureCart Customer Order History
 */

// Only authenticated customers may view their orders.
if (
    !isset($currentUser) ||
    !is_array($currentUser) ||
    ($currentUser['role'] ?? null) !== 'customer'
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

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Orders | SecureCart</title>

    <link
        rel="stylesheet"
        href="<?= $escape($baseUrl) ?>/assets/css/auth.css?v=20261206"
    >
</head>

<body class="orders-body">

    <main class="orders-container">

        <header class="orders-header">
            <div>
                <p class="orders-eyebrow">SECURECART CUSTOMER AREA</p>
                <h1>My Orders</h1>
                <p>View and track your recent purchases.</p>
            </div>

            <a
                href="<?= $escape($baseUrl) ?>/dashboard"
                class="orders-back-link"
            >
                Back to Dashboard
            </a>
        </header>

        <section class="orders-card">

            <div class="orders-card-heading">
                <div>
                    <h2>Order History</h2>
                    <p>
                        Your latest orders are displayed below.
                    </p>
                </div>

                <span class="orders-count">
                    <?= count($orders) ?> orders
                </span>
            </div>

            <?php if (empty($orders)): ?>

                <div class="orders-empty">
                    <div class="orders-empty-icon">📦</div>

                    <h3>No orders yet</h3>

                    <p>
                        You have not placed any orders.
                        Start shopping to see your purchases here.
                    </p>

                    <a
                        href="<?= $escape($baseUrl) ?>/shop"
                        class="orders-shop-button"
                    >
                        Start Shopping
                    </a>
                </div>

            <?php else: ?>

                <div class="orders-list">

                    <?php foreach ($orders as $order): ?>

                        <?php
                        $status = (string) ($order['status'] ?? 'pending');
                        $paymentStatus = (string) (
                            $order['payment_status'] ?? 'unpaid'
                        );

                        $paymentMethod = (string) (
    $order['payment_method'] ?? ''
);

$paymentMethodLabel = match ($paymentMethod) {
    'bank_transfer' => 'BNI Bank Transfer',
    'cod' => 'Cash on Delivery (COD)',
    'simulated' => 'Simulated Payment',
    default => 'Unknown',
};

                        $statusLabel = $statusLabels[$status]
                            ?? 'Unknown';

                        $paymentLabel = $paymentLabels[$paymentStatus]
                            ?? 'Unknown';

                        $createdAt = strtotime(
                            (string) ($order['created_at'] ?? '')
                        );
                        ?>

                        <article class="orders-item">

                            <div class="orders-item-top">

                                <div>
                                    <span class="orders-label">
                                        ORDER NUMBER
                                    </span>

                                    <h3>
                                        <?= $escape($order['order_number'] ?? '') ?>
                                    </h3>
                                </div>

                                <span class="orders-status orders-status-<?= $escape($status) ?>">
                                    <?= $escape($statusLabel) ?>
                                </span>

                            </div>

                            <div class="orders-item-details">

                                <div>
                                    <span class="orders-label">
                                        ORDER DATE
                                    </span>

                                    <strong>
                                        <?= $createdAt !== false
                                            ? $escape(date('d M Y, H:i', $createdAt))
                                            : 'Unavailable'
                                        ?>
                                    </strong>
                                </div>

                                                                <div>
                                    <span class="orders-label">
                                        PAYMENT METHOD
                                    </span>

                                    <strong>
                                        <?= $escape($paymentMethodLabel) ?>
                                    </strong>
                                </div>

                                <div>
                                    <span class="orders-label">
                                        PAYMENT STATUS
                                    </span>

                                    <strong>
                                        <?= $escape($paymentLabel) ?>
                                    </strong>
                                </div>

                                <div>
                                    <span class="orders-label">
                                        DELIVERY
                                    </span>

                                    <strong>FREE</strong>
                                </div>

                                <div>
                                    <span class="orders-label">
                                        TOTAL
                                    </span>

                                    <strong class="orders-total">
                                        Rp<?= number_format(
                                            (float) ($order['total'] ?? 0),
                                            0,
                                            ',',
                                            '.'
                                        ) ?>
                                    </strong>
                                </div>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

        <footer class="orders-footer">
            SecureCart &copy; <?= date('Y') ?>.
            Secure shopping, made simple.
        </footer>

    </main>

</body>
</html>
