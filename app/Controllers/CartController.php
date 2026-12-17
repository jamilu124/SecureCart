<?php

declare(strict_types=1);

/**
 * SecureCart Cart Controller
 *
 * Handles customer shopping cart actions.
 */
final class CartController
{
    /**
     * Display the authenticated customer's shopping cart.
     */
    public static function index(): void
    {
        $currentUser = AuthMiddleware::requireRole('customer');

        $userId = (int) $currentUser['id'];

        $cartId = Cart::getOrCreateActive($userId);

        $items = Cart::getItems($cartId);

        $summary = Cart::getSummary($cartId);

        $appConfig = require dirname(__DIR__, 2) . '/config/app.php';

        require dirname(__DIR__) . '/Views/customer/cart.php';
    }

    /**
     * Add a product to the shopping cart.
     */
    public static function add(): void
    {
        $currentUser = AuthMiddleware::requireRole('customer');

        self::requirePost();
        self::verifyCsrf();

        $productId = filter_var(
            $_POST['product_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $quantity = filter_var(
            $_POST['quantity'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 100]]
        );

        if ($productId === false || $productId === null ||
            $quantity === false || $quantity === null) {
            self::respond(400, 'Invalid product or quantity.');
        }

        $cartId = Cart::getOrCreateActive((int) $currentUser['id']);

        try {
            Cart::addItem(
                $cartId,
                (int) $productId,
                (int) $quantity
            );

            $_SESSION['flash_success'] = 'Product added to your cart.';
        } catch (RuntimeException $exception) {
            $_SESSION['flash_error'] = $exception->getMessage();
        }

        self::redirect('/cart');
    }

    /**
     * Update the quantity of a cart item.
     */
    public static function update(): void
    {
        $currentUser = AuthMiddleware::requireRole('customer');

        self::requirePost();
        self::verifyCsrf();

        $cartItemId = filter_var(
            $_POST['cart_item_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $quantity = filter_var(
            $_POST['quantity'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 100]]
        );

        if ($cartItemId === false || $cartItemId === null ||
            $quantity === false || $quantity === null) {
            self::respond(400, 'Invalid cart item or quantity.');
        }

        $cartId = Cart::getOrCreateActive((int) $currentUser['id']);

        try {
            Cart::updateQuantity(
                $cartId,
                (int) $cartItemId,
                (int) $quantity
            );

            $_SESSION['flash_success'] = 'Cart quantity updated.';
        } catch (RuntimeException $exception) {
            $_SESSION['flash_error'] = $exception->getMessage();
        }

        self::redirect('/cart');
    }

    /**
     * Remove an item from the cart.
     */
    public static function remove(): void
    {
        $currentUser = AuthMiddleware::requireRole('customer');

        self::requirePost();
        self::verifyCsrf();

        $cartItemId = filter_var(
            $_POST['cart_item_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($cartItemId === false || $cartItemId === null) {
            self::respond(400, 'Invalid cart item ID.');
        }

        $cartId = Cart::getOrCreateActive((int) $currentUser['id']);

        try {
            Cart::removeItem($cartId, (int) $cartItemId);

            $_SESSION['flash_success'] = 'Product removed from your cart.';
        } catch (RuntimeException $exception) {
            $_SESSION['flash_error'] = $exception->getMessage();
        }

        self::redirect('/cart');
    }

    /**
     * Verify that the request uses POST.
     */
    private static function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            self::respond(405, 'Method not allowed.');
        }
    }

    /**
     * Verify the submitted CSRF token.
     */
    private static function verifyCsrf(): void
    {
        $token = $_POST['_csrf'] ?? null;

        if (!is_string($token) || !Csrf::verify($token)) {
            self::respond(419, 'Invalid or expired security token.');
        }
    }

    /**
     * Redirect to an application route.
     */
    private static function redirect(string $path): void
    {
        $appConfig = require dirname(__DIR__, 2) . '/config/app.php';

        header(
            'Location: ' . rtrim($appConfig['base_url'], '/') . $path,
            true,
            303
        );

        exit;
    }

    /**
     * Return a safe HTTP error response.
     */
    private static function respond(int $status, string $message): void
    {
        http_response_code($status);
        exit($message);
    }
}
