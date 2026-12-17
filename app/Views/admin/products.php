<?php

declare(strict_types=1);

// Only authenticated administrators can view this page.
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
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$appName = $escape($appConfig['name'] ?? 'SecureCart');
$baseUrl = rtrim((string) ($appConfig['base_url'] ?? ''), '/');
$baseUrlSafe = $escape($baseUrl);
$csrfToken = $escape(Csrf::token());

// Retrieve and clear the one-time success notification.
$successMessage = '';

if (
    isset($_SESSION['flash_success']) &&
    is_string($_SESSION['flash_success'])
) {
    $successMessage = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

$successMessage = $escape($successMessage);

$products = isset($products) && is_array($products)
    ? $products
    : [];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta
        name="description"
        content="SecureCart administrator product management."
    >

    <title>Product Management | <?= $appName ?></title>

    <link
        rel="stylesheet"
        href="<?= $baseUrlSafe ?>/assets/css/admin.css"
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
                    <h1>Product Management</h1>
                </div>

                <a
                    href="<?= $baseUrlSafe ?>/admin/dashboard"
                    class="nav-link"
                >
                    Back to Dashboard
                </a>

            </header>

            <section class="welcome-section">

                <div>
                    <p class="section-label">PRODUCT CATALOG</p>

                    <h2>Manage Your Products</h2>

                    <p>
                        Add products and manage the information displayed
                        in your SecureCart store.
                    </p>
                </div>

                <div class="welcome-badge">
                    <span class="security-indicator"></span>
                    Administrator Access
                </div>

            </section>

            <?php if ($successMessage !== ''): ?>

                <div class="flash-success" role="status" aria-live="polite">
                    <span aria-hidden="true">✓</span>
                    <?= $successMessage ?>
                </div>

            <?php endif; ?>

            <section class="account-section">

                <div class="section-heading">
                    <p class="section-label">NEW PRODUCT</p>
                    <h2>Add a Product</h2>
                </div>

                <form
                    method="POST"
                    action="<?= $baseUrlSafe ?>/admin/products"
                    enctype="multipart/form-data"
                    class="product-form"
                >

                    <input
                        type="hidden"
                        name="_csrf_token"
                        value="<?= $csrfToken ?>"
                    >

                    <div class="form-field">
                        <label for="name">Product Name</label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            maxlength="150"
                            required
                            autocomplete="off"
                            placeholder="Enter product name"
                        >
                    </div>

                    <div class="form-field">
                        <label for="description">Description</label>

                        <textarea
                            id="description"
                            name="description"
                            maxlength="10000"
                            rows="4"
                            placeholder="Describe your product"
                        ></textarea>
                    </div>

                    <div class="product-form-row">

                        <div class="form-field">
                            <label for="price">
                                Price (IDR)
                            </label>

                            <input
                                type="number"
                                id="price"
                                name="price"
                                min="0.01"
                                max="9999999999.99"
                                step="0.01"
                                required
                                placeholder="Example: 25000"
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
                                required
                                placeholder="Example: 50"
                            >
                        </div>

                    </div>

                    <div class="form-field">
                        <label for="product_image">
                            Product Image
                        </label>

                        <input
                            type="file"
                            id="product_image"
                            name="product_image"
                            accept="image/jpeg,image/png,image/webp"
                        >

                        <small>
                            Choose a JPEG, PNG or WebP image.
                            Maximum file size: 5 MB.
                        </small>
                    </div>

                    <button
                        type="submit"
                        class="product-submit-button"
                    >
                        Add Product
                    </button>

                </form>

            </section>

            <section class="account-section product-list-section">

                <div class="section-heading">
                    <p class="section-label">STORE INVENTORY</p>
                    <h2>All Products</h2>
                </div>

                <p class="product-count">
                    Total products: <?= count($products) ?>
                </p>

                <?php if (empty($products)): ?>

                    <div class="empty-products">
                        <h3>No products available yet</h3>

                        <p>
                            Add your first product using the form above.
                        </p>
                    </div>

                <?php else: ?>

                    <div class="product-table-wrapper">

                        <table class="product-table">

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Image</th>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($products as $product): ?>

                                    <tr>

                                        <td>
                                            <?= $escape($product['id'] ?? '') ?>
                                        </td>

                                        <td>
                                            <?php if (!empty($product['image_path'])): ?>

                                                <img
                                                    src="<?= $baseUrlSafe ?>/product-image?id=<?= (int) ($product['id'] ?? 0) ?>"
                                                    alt="<?= $escape($product['name'] ?? 'Product') ?>"
                                                    width="65"
                                                    height="65"
                                                    loading="lazy"
                                                    style="object-fit: cover; border-radius: 8px;"
                                                >

                                            <?php else: ?>

                                                <span>No image</span>

                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= $escape($product['name'] ?? '') ?>
                                            </strong>
                                        </td>

                                        <td>
                                            Rp <?= $escape(
                                                number_format(
                                                    (float) ($product['price'] ?? 0),
                                                    2,
                                                    ',',
                                                    '.'
                                                )
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= $escape($product['stock_quantity'] ?? 0) ?>
                                        </td>

                                        <td>

                                            <?php if ((int) ($product['is_active'] ?? 0) === 1): ?>

                                                <span class="active-status">
                                                    Active
                                                </span>

                                            <?php else: ?>

                                                <span class="feature-status">
                                                    Inactive
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <a
                                                href="<?= $baseUrlSafe ?>/admin/products/edit?id=<?= $escape($product['id'] ?? '') ?>"
                                                class="product-edit-button"
                                            >
                                                Edit
                                            </a>

                                            <form
                                                method="POST"
                                                action="<?= $baseUrlSafe ?>/admin/products/status"
                                                class="product-status-form"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="_csrf_token"
                                                    value="<?= $csrfToken ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= $escape($product['id'] ?? '') ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="status"
                                                    value="<?= (int) ($product['is_active'] ?? 0) === 1 ? 'inactive' : 'active' ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="product-status-button"
                                                >
                                                    <?= (int) ($product['is_active'] ?? 0) === 1 ? 'Deactivate' : 'Activate' ?>
                                                </button>

                                            </form>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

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
