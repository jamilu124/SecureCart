<?php

declare(strict_types=1);

/**
 * SecureCart Customer Storefront
 */

if (!isset($products) || !is_array($products)) {
    $products = [];
}

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$appName = $appConfig['name'] ?? 'SecureCart';
$baseUrl = rtrim($appConfig['base_url'] ?? '', '/');
$baseUrlSafe = $escape($baseUrl);

$csrfToken = Csrf::token();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Shop - <?= $escape($appName) ?></title>

    <link
        rel="stylesheet"
        href="<?= $baseUrlSafe ?>/assets/css/shop.css"
    >
</head>

<body>

<header class="shop-header">
    <div class="shop-header-container">

        <a href="<?= $baseUrlSafe ?>/shop" class="shop-logo">
            <?= $escape($appName) ?>
        </a>

        <nav class="shop-navigation">
            <a href="<?= $baseUrlSafe ?>/shop">Shop</a>
            <a href="<?= $baseUrlSafe ?>/cart">My Cart</a>
            <a href="<?= $baseUrlSafe ?>/dashboard">Dashboard</a>
        </nav>

    </div>
</header>

<main class="shop-main">

    <section class="shop-hero">
        <p class="shop-eyebrow">WELCOME TO SECURECART</p>

        <h1>Discover Products You'll Love</h1>

        <p>
            Browse our available products and find something
            you would love to have.
        </p>
    </section>

    <section class="shop-products">

        <div class="shop-section-heading">
            <div>
                <h2>Our Products</h2>
                <p>Explore our available collection.</p>
            </div>

            <span class="shop-product-count">
                <?= count($products) ?> products
            </span>
        </div>

        <?php if (empty($products)): ?>

            <div class="shop-empty">
                <h3>No products available yet</h3>
                <p>Please check back later for new products.</p>
            </div>

        <?php else: ?>

            <div class="shop-product-grid">

                <?php foreach ($products as $product): ?>

                    <?php
                    $productId = (int) ($product['id'] ?? 0);
                    $stockQuantity = (int) ($product['stock_quantity'] ?? 0);
                    $isAvailable = $productId > 0 && $stockQuantity > 0;
                    ?>

                    <article class="shop-product-card">

                        <div class="shop-product-image">

                            <?php if (
                                is_string($product['image_path'] ?? null) &&
                                $product['image_path'] !== ''
                            ): ?>

                                <img
                                    src="<?= $baseUrlSafe ?>/product-image?id=<?= $productId ?>"
                                    alt="<?= $escape($product['name'] ?? 'Product') ?>"
                                    loading="lazy"
                                >

                            <?php else: ?>

                                <span>No image available</span>

                            <?php endif; ?>

                        </div>

                        <div class="shop-product-details">

                            <h3>
                                <?= $escape($product['name'] ?? '') ?>
                            </h3>

                            <p class="shop-product-description">
                                <?= $escape($product['description'] ?? '') ?>
                            </p>

                            <div class="shop-product-bottom">

                                <strong>
                                    Rp <?= number_format(
                                        (float) ($product['price'] ?? 0),
                                        0,
                                        ',',
                                        '.'
                                    ) ?>
                                </strong>

                                <span>
                                    <?= $isAvailable
                                        ? 'In Stock'
                                        : 'Out of Stock' ?>
                                </span>

                            </div>

                            <?php if ($isAvailable): ?>

                                <form
                                    method="POST"
                                    action="<?= $baseUrlSafe ?>/cart/add"
                                    class="shop-add-cart-form"
                                >

                                    <input
                                        type="hidden"
                                        name="_csrf"
                                        value="<?= $escape($csrfToken) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?= $productId ?>"
                                    >

                                    <label for="quantity-<?= $productId ?>">
                                        Quantity
                                    </label>

                                    <input
                                        type="number"
                                        id="quantity-<?= $productId ?>"
                                        name="quantity"
                                        value="1"
                                        min="1"
                                        max="<?= min($stockQuantity, 100) ?>"
                                        required
                                    >

                                    <button
                                        type="submit"
                                        class="shop-add-cart-button"
                                    >
                                        Add to Cart
                                    </button>

                                </form>

                            <?php else: ?>

                                <button
                                    type="button"
                                    disabled
                                >
                                    Currently Unavailable
                                </button>

                            <?php endif; ?>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</main>

<footer class="shop-footer">
    <p>
        &copy; <?= date('Y') ?> <?= $escape($appName) ?>.
        All rights reserved.
    </p>
</footer>

</body>
</html>
