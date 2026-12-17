<?php

declare(strict_types=1);

/**
 * SecureCart Product Controller
 *
 * Handles administrator product operations
 * and the customer storefront.
 */
final class ProductController
{
    /**
     * Display the administrator product management page.
     */
    public static function index(): void
    {
        $currentUser = AuthMiddleware::requireRole('admin');

        $appConfig = require dirname(__DIR__, 2) . '/config/app.php';

        $products = Product::getAll();

        require dirname(__DIR__) . '/Views/admin/products.php';
    }

    /**
     * Display the product editing page.
     */
    public static function edit(): void
    {
        $currentUser = AuthMiddleware::requireRole('admin');

        $appConfig = require dirname(__DIR__, 2) . '/config/app.php';

        $productId = filter_input(
            INPUT_GET,
            'id',
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        if ($productId === false || $productId === null) {
            self::respond(400, 'Invalid product ID.');
        }

        $product = Product::findById((int) $productId);

        if ($product === null) {
            self::respond(404, 'Product not found.');
        }

        require dirname(__DIR__) . '/Views/admin/product-edit.php';
    }

    /**
     * Create a new product.
     */
    public static function store(): void
    {
        AuthMiddleware::requireRole('admin');

        self::requirePost();
        self::verifyCsrf();

        $name = self::postString('name');
        $description = self::postString('description');
        $priceInput = self::postString('price');
        $stockInput = self::postString('stock_quantity');

        // Validate product name.
        if (
            $name === '' ||
            strlen($name) > 150 ||
            preg_match('/[\x00-\x1F\x7F]/', $name)
        ) {
            self::respond(
                422,
                'Product name must contain 1 to 150 valid characters.'
            );
        }

        // Validate product description.
        if (strlen($description) > 10000) {
            self::respond(422, 'Product description is too long.');
        }

        // Validate product price.
        if (
            $priceInput === '' ||
            !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $priceInput) ||
            (float) $priceInput <= 0
        ) {
            self::respond(422, 'Enter a valid product price.');
        }

        // Validate stock quantity.
        if (!preg_match('/^(0|[1-9]\d{0,8})$/', $stockInput)) {
            self::respond(422, 'Enter a valid stock quantity.');
        }

        $price = number_format((float) $priceInput, 2, '.', '');
        $slug = self::generateSlug($name);

        // Image selection is optional.
        $imagePath = null;

        if (isset($_FILES['product_image'])) {
            if (!is_array($_FILES['product_image'])) {
                self::respond(422, 'Invalid image upload.');
            }

            if (
                !isset($_FILES['product_image']['error']) ||
                $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                try {
                    $imagePath = ProductImage::upload(
                        $_FILES['product_image']
                    );
                } catch (RuntimeException $exception) {
                    error_log(
                        'SecureCart product image upload failed: ' .
                        $exception->getMessage()
                    );

                    self::respond(
                        422,
                        'The product image could not be processed. Please choose a valid JPEG, PNG or WebP image up to 5 MB.'
                    );
                }
            }
        }

        // Create the product in the database.
        try {
            $productId = Product::create([
                'name' => $name,
                'slug' => $slug,
                'description' => $description !== ''
                    ? $description
                    : null,
                'price' => $price,
                'stock_quantity' => (int) $stockInput,
                'image_path' => $imagePath,
                'is_active' => 1,
            ]);
        } catch (PDOException $exception) {
            // Remove the uploaded image if database creation fails.
            if ($imagePath !== null) {
                try {
                    ProductImage::delete($imagePath);
                } catch (RuntimeException $cleanupException) {
                    error_log(
                        'SecureCart image cleanup failed: ' .
                        $cleanupException->getMessage()
                    );
                }
            }

            error_log(
                'SecureCart product creation failed: ' .
                $exception->getMessage()
            );

            self::respond(
                500,
                'Unable to create this product. Check whether its name or slug already exists.'
            );
        }

        // Record product creation.
        try {
            ActivityLogger::log(
                'product_created',
                'Administrator created product: ' . $name .
                ' (ID: ' . $productId . ')',
                (int) $_SESSION['user']['id'],
                'info'
            );
        } catch (Throwable $exception) {
            error_log(
                'SecureCart product creation activity logging failed: ' .
                $exception->getMessage()
            );
        }

        $_SESSION['flash_success'] = 'Product created successfully!';

        self::redirect('/admin/products');
    }

    /**
     * Update an existing product.
     */
    public static function update(): void
    {
        AuthMiddleware::requireRole('admin');

        self::requirePost();
        self::verifyCsrf();

        $productId = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        if ($productId === false || $productId === null) {
            self::respond(422, 'Invalid product ID.');
        }

        $existingProduct = Product::findById((int) $productId);

        if ($existingProduct === null) {
            self::respond(404, 'Product not found.');
        }

        $name = self::postString('name');
        $description = self::postString('description');
        $priceInput = self::postString('price');
        $stockInput = self::postString('stock_quantity');

        // Validate product name.
        if (
            $name === '' ||
            strlen($name) > 150 ||
            preg_match('/[\x00-\x1F\x7F]/', $name)
        ) {
            self::respond(
                422,
                'Product name must contain 1 to 150 valid characters.'
            );
        }

        // Validate description.
        if (strlen($description) > 10000) {
            self::respond(422, 'Product description is too long.');
        }

        // Validate price.
        if (
            $priceInput === '' ||
            !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $priceInput) ||
            (float) $priceInput <= 0
        ) {
            self::respond(422, 'Enter a valid product price.');
        }

        // Validate stock quantity.
        if (!preg_match('/^(0|[1-9]\d{0,8})$/', $stockInput)) {
            self::respond(422, 'Enter a valid stock quantity.');
        }

        $price = number_format((float) $priceInput, 2, '.', '');

        // Preserve the existing image unless a replacement is uploaded.
        $newImagePath = null;
        $imagePath = $existingProduct['image_path'] ?? null;

        if (isset($_FILES['product_image'])) {
            if (!is_array($_FILES['product_image'])) {
                self::respond(422, 'Invalid image upload.');
            }

            $uploadError = $_FILES['product_image']['error'] ?? null;

            if ($uploadError !== UPLOAD_ERR_NO_FILE) {
                try {
                    $newImagePath = ProductImage::upload(
                        $_FILES['product_image']
                    );

                    $imagePath = $newImagePath;
                } catch (RuntimeException $exception) {
                    error_log(
                        'SecureCart product image replacement failed: ' .
                        $exception->getMessage()
                    );

                    self::respond(
                        422,
                        'The new product image could not be processed. Please choose a valid JPEG, PNG or WebP image up to 5 MB.'
                    );
                }
            }
        }

        // Update the product in the database.
        try {
            $updated = Product::update(
                (int) $productId,
                [
                    'name' => $name,
                    'slug' => $existingProduct['slug'],
                    'description' => $description !== ''
                        ? $description
                        : null,
                    'price' => $price,
                    'stock_quantity' => (int) $stockInput,
                    'image_path' => $imagePath,
                ]
            );

            if (!$updated) {
                if ($newImagePath !== null) {
                    try {
                        ProductImage::delete($newImagePath);
                    } catch (RuntimeException $cleanupException) {
                        error_log(
                            'SecureCart new image cleanup failed: ' .
                            $cleanupException->getMessage()
                        );
                    }
                }

                self::respond(500, 'Unable to update this product.');
            }
        } catch (PDOException $exception) {
            // Remove the replacement image if the database update fails.
            if ($newImagePath !== null) {
                try {
                    ProductImage::delete($newImagePath);
                } catch (RuntimeException $cleanupException) {
                    error_log(
                        'SecureCart new image cleanup failed: ' .
                        $cleanupException->getMessage()
                    );
                }
            }

            error_log(
                'SecureCart product update failed: ' .
                $exception->getMessage()
            );

            self::respond(
                500,
                'Unable to update this product. Please check the submitted information.'
            );
        }

        // Delete the previous image only after the database update succeeds.
        $oldImagePath = $existingProduct['image_path'] ?? null;

        if (
            $newImagePath !== null &&
            is_string($oldImagePath) &&
            $oldImagePath !== '' &&
            $oldImagePath !== $newImagePath
        ) {
            try {
                ProductImage::delete($oldImagePath);
            } catch (RuntimeException $exception) {
                error_log(
                    'SecureCart old product image cleanup failed: ' .
                    $exception->getMessage()
                );
            }
        }

        // Activity logging must not undo a successful product update.
        try {
            ActivityLogger::log(
                'product_updated',
                'Administrator updated product ID ' . $productId,
                (int) $_SESSION['user']['id'],
                'info'
            );
        } catch (Throwable $exception) {
            error_log(
                'SecureCart product update activity logging failed: ' .
                $exception->getMessage()
            );
        }

        $_SESSION['flash_success'] = 'Product updated successfully!';

        self::redirect('/admin/products');
    }

    /**
     * Activate or deactivate a product.
     */
    public static function setStatus(): void
    {
        AuthMiddleware::requireRole('admin');

        self::requirePost();
        self::verifyCsrf();

        $id = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        $status = $_POST['status'] ?? '';

        if ($id === false || $id === null) {
            self::respond(400, 'Invalid product ID.');
        }

        if (
            !is_string($status) ||
            !in_array($status, ['active', 'inactive'], true)
        ) {
            self::respond(400, 'Invalid product status.');
        }

        $product = Product::findById((int) $id);

        if ($product === null) {
            self::respond(404, 'Product not found.');
        }

        $active = ($status === 'active');

        try {
            $updated = Product::setActive((int) $id, $active);

            if (!$updated) {
                self::respond(500, 'Unable to update the product status.');
            }

            try {
                ActivityLogger::log(
                    $active ? 'product_activated' : 'product_deactivated',
                    $active
                        ? 'Product activated: ' . $product['name']
                        : 'Product deactivated: ' . $product['name'],
                    (int) $_SESSION['user']['id'],
                    'info'
                );
            } catch (Throwable $exception) {
                error_log(
                    'SecureCart product status activity logging failed: ' .
                    $exception->getMessage()
                );
            }

            $_SESSION['flash_success'] = $active
                ? 'Product activated successfully!'
                : 'Product deactivated successfully!';

            self::redirect('/admin/products');
        } catch (PDOException $exception) {
            error_log(
                'SecureCart product status update failed: ' .
                $exception->getMessage()
            );

            self::respond(
                500,
                'Unable to update the product status. Please try again.'
            );
        }
    }

    /**
     * Delete a product image.
     *
     * Only authenticated administrators can perform this action.
     */
    public static function deleteImage(): void
    {
        AuthMiddleware::requireRole('admin');

        self::requirePost();
        self::verifyCsrf();

        $id = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        if ($id === false || $id === null) {
            self::respond(400, 'Invalid product ID.');
        }

        $product = Product::findById((int) $id);

        if ($product === null) {
            self::respond(404, 'Product not found.');
        }

        $imagePath = $product['image_path'] ?? null;

        if ($imagePath === null || $imagePath === '') {
            $_SESSION['flash_success'] = 'This product has no image to delete.';

            self::redirect(
                '/admin/products/edit?id=' . (int) $id
            );
        }

        // Clear the database reference before deleting the file.
        if (!Product::clearImage((int) $id)) {
            throw new RuntimeException(
                'Unable to remove the product image reference.'
            );
        }

        $cleanupSuccessful = true;

        // Delete the physical file after the database update.
        try {
            ProductImage::delete($imagePath);
        } catch (RuntimeException $exception) {
            $cleanupSuccessful = false;

            error_log(
                'SecureCart image cleanup failed for product ' .
                (int) $id . ': ' . $exception->getMessage()
            );
        }

        // Record the administrator's action.
        try {
            ActivityLogger::log(
                'product_image_deleted',
                'Product image removed for product ID ' . (int) $id,
                (int) $_SESSION['user']['id'],
                'info'
            );
        } catch (Throwable $exception) {
            error_log(
                'SecureCart activity logging failed: ' .
                $exception->getMessage()
            );
        }

        $_SESSION['flash_success'] = $cleanupSuccessful
            ? 'Product image deleted successfully!'
            : 'Image removed from the product. File cleanup requires administrator attention.';

        self::redirect(
            '/admin/products/edit?id=' . (int) $id
        );
    }

    /**
     * Display the customer storefront.
     */
    public static function shop(): void
    {
        $appConfig = require dirname(__DIR__, 2) . '/config/app.php';

        // Only display active products.
        $products = Product::getAll(false);

        require dirname(__DIR__) . '/Views/customer/shop.php';
    }

    /**
     * Safely serve a stored product image.
     */
    public static function image(): void
    {
        // Only GET requests are allowed.
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
            self::respond(405, 'Method not allowed.');
        }

        // Validate the product ID.
        $productId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        if ($productId === false || $productId === null) {
            self::respond(404, 'Image not found.');
        }

        // Retrieve the product.
        $product = Product::findById((int) $productId);

        if (
            !is_array($product) ||
            !isset($product['is_active']) ||
            (
                (int) $product['is_active'] !== 1 &&
                (
                    !isset($_SESSION['user']['role']) ||
                    $_SESSION['user']['role'] !== 'admin'
                )
            )
        ) {
            self::respond(404, 'Image not found.');
        }

        // Resolve the stored path safely.
        $imagePath = ProductImage::getAbsolutePath(
            $product['image_path'] ?? null
        );

        if ($imagePath === null) {
            self::respond(404, 'Image not found.');
        }

        // Verify the actual stored image type.
        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($imagePath);

        $allowedMimeTypes = [
            'image/jpeg',
            'image/png',
            'image/webp',
        ];

        if (
            !is_string($mimeType) ||
            !in_array($mimeType, $allowedMimeTypes, true)
        ) {
            self::respond(404, 'Image not found.');
        }

        $fileSize = filesize($imagePath);

        if ($fileSize === false || $fileSize <= 0) {
            self::respond(404, 'Image not found.');
        }

        // Send safe image response headers.
        header('Content-Type: ' . $mimeType);
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . $fileSize);
        header('Cache-Control: private, max-age=3600');
        header('Content-Disposition: inline');

        readfile($imagePath);
        exit;
    }

    /**
     * Generate a URL-friendly product slug.
     */
    private static function generateSlug(string $name): string
    {
        $slug = strtolower(trim($name));

        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim((string) $slug, '-');

        if ($slug === '') {
            self::respond(
                422,
                'The product name cannot generate a valid URL slug.'
            );
        }

        return rtrim(substr($slug, 0, 180), '-');
    }

    /**
     * Retrieve and validate a string from POST data.
     */
    private static function postString(string $key): string
    {
        $value = $_POST[$key] ?? '';

        if (!is_string($value)) {
            self::respond(422, 'Invalid form submission.');
        }

        return trim($value);
    }

    /**
     * Require a POST request.
     */
    private static function requirePost(): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            self::respond(405, 'Method not allowed.');
        }
    }

    /**
     * Verify the submitted CSRF token.
     */
    private static function verifyCsrf(): void
    {
        $token = $_POST['_csrf_token'] ?? null;

        if (!is_string($token) || !Csrf::verify($token)) {
            self::respond(403, 'Invalid or expired security token.');
        }
    }

    /**
     * Redirect to an internal application route.
     */
    private static function redirect(string $path): void
    {
        $appConfig = require dirname(__DIR__, 2) . '/config/app.php';

        $baseUrl = rtrim(
            (string) $appConfig['base_url'],
            '/'
        );

        header('Location: ' . $baseUrl . $path, true, 303);
        exit;
    }

    /**
     * Return a safe plain-text response.
     */
    private static function respond(int $status, string $message): void
    {
        http_response_code($status);
        header('Content-Type: text/plain; charset=UTF-8');

        exit($message);
    }
}
