<?php

declare(strict_types=1);

/**
 * SecureCart Customer Shopping Cart
 */

// Only authenticated customers can view this page.
if (
    !isset($currentUser) ||
    !is_array($currentUser) ||
    ($currentUser['role'] ?? null) !== 'customer'
) {
    http_response_code(403);
    exit('Access denied.');
}

// Safely escape dynamic output.
$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$baseUrlSafe = rtrim(
    (string) ($appConfig['base_url'] ?? ''),
    '/'
);

$csrfToken = Csrf::token();

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;

unset(
    $_SESSION['flash_success'],
    $_SESSION['flash_error']
);

// Format prices for display.
$formatPrice = static function ($amount): string {
    return 'Rp ' . number_format(
        (float) $amount,
        0,
        ',',
        '.'
    );
};

$totalItems = (int) ($summary['total_items'] ?? 0);
$totalQuantity = (int) ($summary['total_quantity'] ?? 0);
$subtotal = $summary['subtotal'] ?? '0.00';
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
        content="Review and manage your SecureCart shopping cart."
    >

    <title>My Shopping Cart | SecureCart</title>

    <link
        rel="stylesheet"
        href="<?= $baseUrlSafe ?>/assets/css/shop.css"
    >
</head>

<body>

<header class="shop-header">
    <div class="shop-header-inner">

        <a
            href="<?= $baseUrlSafe ?>/shop"
            class="shop-logo"
        >
            SecureCart
        </a>

        <nav class="shop-navigation">
            <a href="<?= $baseUrlSafe ?>/shop">
                Continue Shopping
            </a>

            <a href="<?= $baseUrlSafe ?>/dashboard">
                Dashboard
            </a>
        </nav>

    </div>
</header>

<main class="shop-container">

    <section class="shop-heading">
        <h1>My Shopping Cart</h1>

        <p>
            Review your selected products before checkout.
        </p>
    </section>

    <?php if (is_string($flashSuccess) && $flashSuccess !== ''): ?>
        <div class="shop-notice shop-notice-success" role="status">
            <?= $escape($flashSuccess) ?>
        </div>
    <?php endif; ?>

    <?php if (is_string($flashError) && $flashError !== ''): ?>
        <div class="shop-notice shop-notice-error" role="alert">
            <?= $escape($flashError) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($items)): ?>

        <section class="cart-empty">
            <h2>Your cart is empty</h2>

            <p>
                You have not added any products to your cart yet.
            </p>

            <a
                href="<?= $baseUrlSafe ?>/shop"
                class="shop-button"
            >
                Browse Products
            </a>
        </section>

    <?php else: ?>

        <section class="cart-content">

            <div class="cart-items">

                <?php foreach ($items as $item): ?>

                    <?php
                    $itemId = (int) ($item['cart_item_id'] ?? 0);
                    $productId = (int) ($item['product_id'] ?? 0);
                    $quantity = (int) ($item['quantity'] ?? 0);
                    $price = (string) ($item['price'] ?? '0.00');
                    $lineTotal = (float) $price * $quantity;
                    $isActive = (int) ($item['is_active'] ?? 0) === 1;
                    ?>

                    <article class="cart-item">

                        <div class="cart-item-image">

                            <?php if (
                                is_string($item['image_path'] ?? null) &&
                                $item['image_path'] !== ''
                            ): ?>

                                <img
                                    src="<?= $baseUrlSafe ?>/product-image?id=<?= $productId ?>"
                                    alt="<?= $escape($item['name'] ?? 'Product') ?>"
                                    loading="lazy"
                                >

                            <?php else: ?>

                                <div class="cart-image-placeholder">
                                    No image
                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="cart-item-details">

                            <h2>
                                <?= $escape($item['name'] ?? '') ?>
                            </h2>

                            <p class="cart-item-price">
                                <?= $formatPrice($price) ?>
                            </p>

                            <?php if (!$isActive): ?>

                                <p class="cart-unavailable" role="alert">
                                    This product is currently unavailable.
                                </p>

                            <?php endif; ?>

                            <p>
                                Subtotal:
                                <strong>
                                    <?= $formatPrice($lineTotal) ?>
                                </strong>
                            </p>

                            <div class="cart-item-actions">

                                <?php if ($isActive): ?>

                                    <form
                                        method="POST"
                                        action="<?= $baseUrlSafe ?>/cart/update"
                                        class="cart-update-form"
                                    >

                                        <input
                                            type="hidden"
                                            name="_csrf"
                                            value="<?= $escape($csrfToken) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="cart_item_id"
                                            value="<?= $itemId ?>"
                                        >

                                        <label for="quantity-<?= $itemId ?>">
                                            Quantity
                                        </label>

                                        <input
                                            type="number"
                                            id="quantity-<?= $itemId ?>"
                                            name="quantity"
                                            min="1"
                                            max="100"
                                            value="<?= $quantity ?>"
                                            required
                                        >

                                        <button type="submit">
                                            Update
                                        </button>

                                    </form>

                                <?php endif; ?>

                                <form
                                    method="POST"
                                    action="<?= $baseUrlSafe ?>/cart/remove"
                                    class="cart-remove-form"
                                >

                                    <input
                                        type="hidden"
                                        name="_csrf"
                                        value="<?= $escape($csrfToken) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="cart_item_id"
                                        value="<?= $itemId ?>"
                                    >

                                    <button type="submit">
                                        Remove
                                    </button>

                                </form>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <aside class="cart-summary">

                <h2>Order Summary</h2>

                <p>
                    Different products:
                    <strong><?= $totalItems ?></strong>
                </p>

                <p>
                    Total quantity:
                    <strong><?= $totalQuantity ?></strong>
                </p>

                <div class="cart-summary-total">

                    <span>Subtotal</span>

                    <strong>
                        <?= $formatPrice($subtotal) ?>
                    </strong>

                </div>

                <p class="cart-checkout-note">
    Enjoy free delivery on every order.
    Your order total will be confirmed during checkout.
</p>

<a
    href="<?= $baseUrlSafe ?>/checkout"
    class="btn btn-primary"
>
    Proceed to Checkout
</a>

<a href="<?= $baseUrlSafe ?>/shop">
    Continue Shopping
</a>

</aside>

</section>

    <?php endif; ?>

</main>

<footer class="shop-footer">
    <p>
        &copy; <?= date('Y') ?> SecureCart.
        All rights reserved.
    </p>
</footer>

</body>
</html>
