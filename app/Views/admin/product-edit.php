<?php

declare(strict_types=1);

// Only authenticated administrators can access this page.
if (
    !isset($currentUser) ||
    !is_array($currentUser) ||
    ($currentUser['role'] ?? null) !== 'admin'
) {
    http_response_code(403);
    exit('Access denied.');
}

// Escape dynamic output safely.
$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$appName = $escape($appConfig['name'] ?? 'SecureCart');
$baseUrl = rtrim((string) ($appConfig['base_url'] ?? ''), '/');
$baseUrlSafe = $escape($baseUrl);
$csrfToken = $escape(Csrf::token());

// Ensure a valid product was provided.
if (!isset($product) || !is_array($product)) {
    http_response_code(404);
    exit('Product not found.');
}

$productId = filter_var(
    $product['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($productId === false || $productId === null) {
    http_response_code(404);
    exit('Invalid product.');
}

$hasProductImage = is_string($product['image_path'] ?? null)
    && $product['image_path'] !== '';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta
        name="description"
        content="SecureCart administrator product editing."
    >

    <title>Edit Product | <?= $appName ?></title>

    <link
        rel="stylesheet"
        href="<?= $baseUrlSafe ?>/assets/css/admin.css"
    >

    <script
        src="<?= $baseUrlSafe ?>/assets/js/product-image.js"
        defer
    ></script>
</head>

<body>

    <div class="admin-layout">

        <aside class="admin-sidebar">

            <div class="sidebar-brand">
                <h2><?= $appName ?></h2>
                <span>ADMINISTRATION</span>
            </div>

            <nav class="sidebar-navigation" aria-label="Main navigation">

                <a
                    href="<?= $baseUrlSafe ?>/admin/dashboard"
                    class="nav-link"
                >
                    <span class="nav-icon">▦</span>
                    Dashboard
                </a>

                <a
                    href="<?= $baseUrlSafe ?>/admin/products"
                    class="nav-link active"
                    aria-current="page"
                >
                    <span class="nav-icon">▤</span>
                    Products
                </a>

                <a
                    href="<?= $baseUrlSafe ?>/admin/dashboard#account"
                    class="nav-link"
                >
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
                    <p class="topbar-label">INVENTORY CONTROL</p>
                    <h1>Edit Product</h1>
                </div>

                <a
                    href="<?= $baseUrlSafe ?>/admin/products"
                    class="nav-link"
                >
                    Back to Products
                </a>

            </header>

            <section class="welcome-section">

                <div>
                    <p class="section-label">PRODUCT CATALOG</p>

                    <h2>Update Product Information</h2>

                    <p>
                        Make changes to the selected product.
                        Review all details before saving.
                    </p>
                </div>

                <div class="welcome-badge">
                    <span class="security-indicator"></span>
                    Administrator Access
                </div>

            </section>

            <section class="account-section">

                <div class="section-heading">
                    <p class="section-label">PRODUCT INFORMATION</p>
                    <h2>Editing: <?= $escape($product['name']) ?></h2>
                </div>

                <form
                    method="POST"
                    action="<?= $baseUrlSafe ?>/admin/products/update"
                    enctype="multipart/form-data"
                    class="product-form"
                >

                    <input
                        type="hidden"
                        name="_csrf_token"
                        value="<?= $csrfToken ?>"
                    >

                    <input
                        type="hidden"
                        name="id"
                        value="<?= $productId ?>"
                    >

                    <div class="form-field">

                        <label for="name">Product Name</label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            maxlength="150"
                            value="<?= $escape($product['name']) ?>"
                            required
                            autocomplete="off"
                        >

                    </div>

                    <div class="form-field">

                        <label for="description">Description</label>

                        <textarea
                            id="description"
                            name="description"
                            maxlength="10000"
                            rows="5"
                        ><?= $escape($product['description'] ?? '') ?></textarea>

                    </div>

                    <div class="product-form-row">

                        <div class="form-field">

                            <label for="price">Price (IDR)</label>

                            <input
                                type="number"
                                id="price"
                                name="price"
                                min="0.01"
                                max="9999999999.99"
                                step="0.01"
                                value="<?= $escape($product['price']) ?>"
                                required
                            >

                        </div>

                        <div class="form-field">

                            <label for="stock_quantity">
                                Stock Quantity
                            </label>

                            <input
                                type="number"
                                id="stock_quantity"
                                name="stock_quantity"
                                min="0"
                                max="999999999"
                                step="1"
                                value="<?= $escape($product['stock_quantity']) ?>"
                                required
                            >

                        </div>

                    </div>

                    <div class="form-field">

                        <label>Current Product Image</label>

                        <?php if ($hasProductImage): ?>

                            <p>
                                An image is currently saved for this product.
                            </p>

                            <img
                                src="<?= $baseUrlSafe ?>/product-image?id=<?= $productId ?>"
                                alt="<?= $escape($product['name']) ?>"
                                style="display:block;max-width:220px;max-height:220px;object-fit:contain;margin-top:12px;"
                            >

                        <?php else: ?>

                            <p>
                                This product does not have an image yet.
                            </p>

                        <?php endif; ?>

                    </div>

                    <div class="form-field">

                        <label for="product_image">
                            Upload a New Product Image
                        </label>

                        <input
                            type="file"
                            id="product_image"
                            name="product_image"
                            accept="image/jpeg,image/png,image/webp"
                        >

                        <small>
                            Optional. Leave empty to keep the current image.
                            Accepted formats: JPEG, PNG and WebP.
                            Maximum size: 5 MB.
                        </small>

                    </div>

                    <button
                        type="submit"
                        class="product-submit-button"
                    >
                        Save Product Changes
                    </button>

                </form>

                <?php if ($hasProductImage): ?>

                    <div class="form-field" style="margin-top:24px;">

                        <h3>Remove Product Image</h3>

                        <p>
                            This permanently deletes the saved image file
                            after removing its reference from the database.
                        </p>

                        <form
                            method="POST"
                            action="<?= $baseUrlSafe ?>/admin/products/image-delete"
                            data-confirm="Are you sure you want to delete this image? This action cannot be undone."
                        >

                            <input
                                type="hidden"
                                name="_csrf_token"
                                value="<?= $csrfToken ?>"
                            >

                            <input
                                type="hidden"
                                name="id"
                                value="<?= $productId ?>"
                            >

                            <button
                                type="submit"
                                class="logout-button"
                            >
                                Delete Image
                            </button>

                        </form>

                    </div>

                <?php endif; ?>

            </section>

            <footer class="admin-footer">

                <p>
                    &copy; <?= date('Y') ?> <?= $appName ?>.
                    Secure E-Commerce Management System.
                </p>

                <form
                    method="POST"
                    action="<?= $baseUrlSafe ?>/logout"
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
