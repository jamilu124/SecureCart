<?php

declare(strict_types=1);

/**
 * SecureCart Order Success View
 */

if (
    !isset($currentUser) ||
    !is_array($currentUser) ||
    ($currentUser['role'] ?? null) !== 'customer'
) {
    http_response_code(403);
    exit('Access denied.');
}

if (!isset($order) || !is_array($order)) {
    http_response_code(404);
    exit('Order not found.');
}

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$appConfig = $appConfig ?? [];

$baseUrl = rtrim(
    (string) ($appConfig['base_url'] ?? ''),
    '/'
);

$orderNumber = $escape($order['order_number'] ?? '');
$recipientName = $escape($order['recipient_name'] ?? '');

$total = number_format(
    (float) ($order['total'] ?? 0),
    0,
    ',',
    '.'
);

$orderDate = $escape($order['created_at'] ?? '');

$status = $escape(
    ucfirst((string) ($order['status'] ?? 'pending'))
);

$paymentStatus = $escape(
    ucfirst((string) ($order['payment_status'] ?? 'unpaid'))
);
$paymentMethod = (string) (
    $order['payment_method'] ?? ''
);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Order Successful | SecureCart</title>

    <link
        rel="stylesheet"
        href="<?= $escape($baseUrl) ?>/assets/css/auth.css?v=20261206"
    >
</head>

<body class="order-success-body">

    <main class="order-success-container">

        <section class="order-success-card">

            <div class="order-success-icon" aria-hidden="true">
                ✓
            </div>

            <span class="order-success-label">
                ORDER CONFIRMED
            </span>

            <h1>Order Placed Successfully!</h1>

            <p class="order-success-message">
                Thank you, <?= $recipientName ?>.
                Your order has been received successfully.
            </p>

            <div class="order-success-number">
                <span>Order Number</span>
                <strong><?= $orderNumber ?></strong>
            </div>

            <div class="order-success-divider"></div>

            <h2>Order Details</h2>

            <div class="order-success-details">

                <div class="order-success-row">
                    <span>Order Date</span>
                    <strong><?= $orderDate ?></strong>
                </div>

                <div class="order-success-row">
                    <span>Order Status</span>
                    <strong class="order-pending">
                        <?= $status ?>
                    </strong>
                </div>

                <div class="order-success-row">
                    <span>Payment Status</span>
                    <strong><?= $paymentStatus ?></strong>
                </div>

                <div class="order-success-row">
                    <span>Delivery Fee</span>
                    <strong class="order-free">FREE</strong>
                </div>

            </div>

            <div class="order-success-total">
                <span>Total Amount</span>
                <strong>Rp<?= $total ?></strong>
            </div>

                        <?php if ($paymentMethod === 'bank_transfer'): ?>

                <div class="order-success-divider"></div>

                <h2>BNI Bank Transfer Instructions</h2>

                <div class="order-success-details">

                    <div class="order-success-row">
                        <span>Bank</span>
                        <strong>BNI</strong>
                    </div>

                    <div class="order-success-row">
                        <span>Account Number</span>
                        <strong>1885349819</strong>
                    </div>

                    <div class="order-success-row">
                        <span>Account Holder</span>
                        <strong>Jamilu Ishiyaku Abdulrahman</strong>
                    </div>

                    <div class="order-success-row">
                        <span>Amount to Transfer</span>
                        <strong>Rp<?= $total ?></strong>
                    </div>

                </div>

                <p class="order-success-notice">
                    Please transfer the exact amount to the BNI account.
                    Your payment will remain unpaid until it is verified
                    by the administrator.
                </p>

            <?php elseif ($paymentMethod === 'cod'): ?>

                <div class="order-success-divider"></div>

                <h2>Cash on Delivery (COD)</h2>

                <p class="order-success-notice">
                    You selected Cash on Delivery. Please prepare
                    Rp<?= $total ?> and pay when your order is delivered.
                </p>

            <?php endif; ?>

            <p class="order-success-notice">
                Your order is currently awaiting processing.
                You can check its status later.
            </p>

            <a
                class="order-success-button"
                href="<?= $escape($baseUrl) ?>/shop"
            >
                Continue Shopping
            </a>

            <a
                class="order-success-back"
                href="<?= $escape($baseUrl) ?>/dashboard"
            >
                Back to Dashboard
            </a>

        </section>

    </main>

</body>
</html>
