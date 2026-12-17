<?php

declare(strict_types=1);

/**
 * SecureCart Checkout Controller
 *
 * Handles checkout page display and order submission.
 */
final class CheckoutController
{
    /**
     * Display the checkout form.
     */
    public static function index(): void
    {
        AuthMiddleware::requireRole('customer');

        $userId = (int) ($_SESSION['user']['id'] ?? 0);

        if ($userId < 1) {
            http_response_code(403);
            exit('Access denied.');
        }

        try {
            $cartId = Cart::getOrCreateActive($userId);
            $items = Cart::getItems($cartId);
            $summary = Cart::getSummary($cartId);

            if (empty($items)) {
                $_SESSION['flash_error'] = 'Your shopping cart is empty.';
                self::redirect('/cart');
            }

            foreach ($items as $item) {
                if (
                    !(bool) ($item['is_active'] ?? false) ||
                    (int) ($item['stock_quantity'] ?? 0) < 1 ||
                    (int) $item['quantity'] >
                    (int) $item['stock_quantity']
                ) {
                    $_SESSION['flash_error'] =
                        'Some products in your cart are unavailable or have insufficient stock. Please review your cart.';

                    self::redirect('/cart');
                }
            }

            $appConfig = require dirname(__DIR__, 2)
    . '/config/app.php';

$currentUser = $_SESSION['user'] ?? null;

require dirname(__DIR__)
    . '/Views/customer/checkout.php';
        } catch (Throwable $exception) {
            error_log(
                '[SecureCart] Checkout page error: ' .
                $exception->getMessage()
            );

            http_response_code(500);
            exit('Unable to load checkout. Please try again later.');
        }
    }

    /**
     * Process a customer order.
     */
    public static function store(): void
    {
        AuthMiddleware::requireRole('customer');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('Method not allowed.');
        }

        $token = $_POST['_csrf'] ?? null;

        if (
            !is_string($token) ||
            !Csrf::verify($token)
        ) {
            http_response_code(403);
            exit('Invalid security token. Please refresh and try again.');
        }

        $userId = (int) ($_SESSION['user']['id'] ?? 0);

        if ($userId < 1) {
            http_response_code(403);
            exit('Access denied.');
        }

        $delivery = [
            'recipient_name' => $_POST['recipient_name'] ?? null,
            'phone' => $_POST['phone'] ?? null,
            'delivery_address' => $_POST['delivery_address'] ?? null,
            'city' => $_POST['city'] ?? null,
            'postal_code' => $_POST['postal_code'] ?? null,
            'order_notes' => $_POST['order_notes'] ?? null,
        ];

        try {
           $paymentMethod = $_POST['payment_method'] ?? null;

if (!is_string($paymentMethod)) {
    throw new InvalidArgumentException(
        'Please select a valid payment method.'
    );
}

$order = Order::createFromCart(
    $userId,
    $delivery,
    $paymentMethod
);

            $_SESSION['flash_success'] =
                'Your order has been placed successfully.';

            $_SESSION['last_order_number'] =
                $order['order_number'];

            self::redirect('/order-success');

        } catch (InvalidArgumentException | RuntimeException $exception) {
            $_SESSION['flash_error'] = $exception->getMessage();

            self::redirect('/checkout');

        } catch (Throwable $exception) {
            error_log(
                '[SecureCart] Checkout submission error: ' .
                $exception->getMessage()
            );

            $_SESSION['flash_error'] =
                'We could not complete your order. Please try again.';

            self::redirect('/checkout');
        }
    }
    /**
 * Display the order confirmation page.
 */
public static function success(): void
{
    AuthMiddleware::requireRole('customer');

    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $orderNumber = $_SESSION['last_order_number'] ?? null;

    if (
        $userId < 1 ||
        !is_string($orderNumber) ||
        $orderNumber === ''
    ) {
        http_response_code(404);
        exit('Order not found.');
    }

    try {
        $order = Order::findByOrderNumberForUser(
            $orderNumber,
            $userId
        );

        if ($order === null) {
            unset($_SESSION['last_order_number']);

            http_response_code(404);
            exit('Order not found.');
        }

        // Prevent the confirmation page from being reused
        // as an unrestricted order lookup.
        unset($_SESSION['last_order_number']);

        $appConfig = require dirname(__DIR__, 2)
            . '/config/app.php';

        $currentUser = $_SESSION['user'] ?? null;

        require dirname(__DIR__)
            . '/Views/customer/order-success.php';

    } catch (Throwable $exception) {
        error_log(
            '[SecureCart] Order confirmation error: ' .
            $exception->getMessage()
        );

        http_response_code(500);
        exit('Unable to display your order confirmation.');
    }
}

    /**
     * Redirect to an application route.
     */
    private static function redirect(string $path): void
    {
        $appConfig = require dirname(__DIR__, 2)
            . '/config/app.php';

        $baseUrl = rtrim($appConfig['base_url'], '/');

        header('Location: ' . $baseUrl . $path);
        exit;
    }

    private function __construct()
    {
    }
}
