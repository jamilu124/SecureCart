<?php

declare(strict_types=1);

/**
 * SecureCart Customer Checkout View
 */

// Only authenticated customers can access checkout.
if (
    !isset($currentUser) ||
    !is_array($currentUser) ||
    ($currentUser['role'] ?? null) !== 'customer'
) {
    http_response_code(403);
    exit('Access denied.');
}

if (!isset($items) || !is_array($items)) {
    $items = [];
}

// Safely escape dynamic output.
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

$csrfToken = Csrf::token();

// Format prices in Indonesian Rupiah.
$formatPrice = static function ($amount): string {
    return 'Rp ' . number_format(
        (float) $amount,
        0,
        ',',
        '.'
    );
};

$flashError = $_SESSION['flash_error'] ?? null;

unset($_SESSION['flash_error']);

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
        content="SecureCart secure customer checkout."
    >

    <meta
        name="referrer"
        content="strict-origin-when-cross-origin"
    >

    <title>Checkout | SecureCart</title>

    <link
        rel="stylesheet"
        href="<?= $escape($baseUrl) ?>/assets/css/shop.css"
    >
</head>

<body>

<header class="shop-header">

    <div class="shop-header-inner">

        <a
            href="<?= $escape($baseUrl) ?>/shop"
            class="shop-logo"
        >
            SecureCart
        </a>

        <nav class="shop-navigation">

            <a href="<?= $escape($baseUrl) ?>/shop">
                Shop
            </a>

            <a href="<?= $escape($baseUrl) ?>/cart">
                My Cart
            </a>

            <a href="<?= $escape($baseUrl) ?>/dashboard">
                Dashboard
            </a>

        </nav>

    </div>

</header>

<main class="shop-container checkout-page">

    <section class="shop-heading checkout-heading">

        <h1>Secure Checkout</h1>

        <p>
            Complete your delivery information to place your order.
        </p>

    </section>

    <?php if (
        is_string($flashError) &&
        $flashError !== ''
    ): ?>

        <div
            class="shop-notice shop-notice-error"
            role="alert"
        >
            <?= $escape($flashError) ?>
        </div>

    <?php endif; ?>

    <div class="checkout-layout">

        <!-- Delivery Information -->

        <section class="checkout-form-card">

            <div class="checkout-section-heading">

                <span class="checkout-step">01</span>

                <div>
                    <h2>Delivery Information</h2>

                    <p>
                        Where should we deliver your order?
                    </p>
                </div>

            </div>

            <form
                method="POST"
                action="<?= $escape($baseUrl) ?>/checkout"
                class="checkout-form"
            >

                <input
                    type="hidden"
                    name="_csrf"
                    value="<?= $escape($csrfToken) ?>"
                >

                <div class="checkout-field">

                    <label for="recipient_name">
                        Recipient name
                    </label>

                    <input
                        type="text"
                        id="recipient_name"
                        name="recipient_name"
                        maxlength="100"
                        required
                        autocomplete="name"
                        placeholder="Enter recipient's full name"
                    >

                </div>

                <div class="checkout-field">

                    <label for="phone">
                        Phone number
                    </label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        maxlength="30"
                        required
                        autocomplete="tel"
                        placeholder="Enter your phone number"
                    >

                </div>

                <div class="checkout-field">

                    <label for="delivery_address">
                        Delivery address
                    </label>

                    <textarea
                        id="delivery_address"
                        name="delivery_address"
                        maxlength="10000"
                        rows="4"
                        required
                        autocomplete="street-address"
                        placeholder="Enter your complete delivery address"
                    ></textarea>

                </div>

                <div class="checkout-field-row">

                    <div class="checkout-field">

                        <label for="city">
                            City
                        </label>

                        <input
                            type="text"
                            id="city"
                            name="city"
                            maxlength="100"
                            required
                            autocomplete="address-level2"
                            placeholder="Enter your city"
                        >

                    </div>

                    <div class="checkout-field">

                        <label for="postal_code">
                            Postal code
                        </label>

                        <input
                            type="text"
                            id="postal_code"
                            name="postal_code"
                            maxlength="20"
                            required
                            autocomplete="postal-code"
                            placeholder="Postal code"
                        >

                    </div>

                </div>

                <div class="checkout-field">

                    <label for="order_notes">
                        Order notes
                        <span class="checkout-optional">
                            (Optional)
                        </span>
                    </label>

                    <textarea
                        id="order_notes"
                        name="order_notes"
                        maxlength="2000"
                        rows="3"
                        placeholder="Any special delivery instructions?"
                    ></textarea>

                </div>

                                <div class="checkout-field">

                    <label for="payment_method">
                        Payment Method
                    </label>

                    <select
                        id="payment_method"
                        name="payment_method"
                        required
                    >
                        <option value="">
                            Select your payment method
                        </option>

                        <option value="bank_transfer">
                            BNI Bank Transfer
                        </option>

                        <option value="cod">
                            Cash on Delivery (COD)
                        </option>

                    </select>

                </div>

                <div class="checkout-submit-area">

                    <button
                        type="submit"
                        class="checkout-place-order-button"
                    >
                        Place Order
                    </button>

                    <p>
                        By placing your order, you confirm that
                        your delivery information is correct.
                    </p>

                </div>

            </form>

        </section>

        <!-- Order Summary -->

        <aside class="checkout-summary-card">

            <div class="checkout-section-heading">

                <span class="checkout-step">02</span>

                <div>
                    <h2>Order Summary</h2>

                    <p>
                        Review your selected products.
                    </p>
                </div>

            </div>

            <div class="checkout-products">

                <?php foreach ($items as $item): ?>

                    <?php
                    $quantity = (int) ($item['quantity'] ?? 0);
                    $price = (float) ($item['price'] ?? 0);
                    $itemSubtotal = $price * $quantity;
                    ?>

                    <article class="checkout-product">

                        <div class="checkout-product-details">

                            <h3>
                                <?= $escape($item['name'] ?? '') ?>
                            </h3>

                            <p>
                                Quantity: <?= $quantity ?>
                            </p>

                            <p>
                                <?= $formatPrice($price) ?> each
                            </p>

                        </div>

                        <strong class="checkout-product-total">
                            <?= $formatPrice($itemSubtotal) ?>
                        </strong>

                    </article>

                <?php endforeach; ?>

            </div>

            <div class="checkout-calculations">

                <div class="checkout-calculation-row">

                    <span>Products subtotal</span>

                    <strong>
                        <?= $formatPrice($subtotal) ?>
                    </strong>

                </div>

                <div class="checkout-calculation-row">

                    <span>Delivery fee</span>

                    <strong class="checkout-free-delivery">
                        FREE
                    </strong>

                </div>

                <div class="checkout-grand-total">

                    <span>Total payment</span>

                    <strong>
                        <?= $formatPrice($subtotal) ?>
                    </strong>

                </div>

            </div>

            <div class="checkout-delivery-notice">

                <strong>Free Delivery</strong>

                <p>
                    Enjoy free delivery on every SecureCart order.
                </p>

            </div>


            <a
                href="<?= $escape($baseUrl) ?>/cart"
                class="checkout-return-link"
            >
                Return to Shopping Cart
            </a>

        </aside>

    </div>

</main>

<footer class="shop-footer">

    <p>
        &copy; <?= date('Y') ?> SecureCart.
        All rights reserved.
    </p>

</footer>

</body>
</html>
