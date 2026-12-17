<?php

declare(strict_types=1);

/**
 * SecureCart Admin Order Controller
 *
 * Handles administrator order management.
 */

final class AdminOrderController
{
    /**
     * Display all recent customer orders.
     */
    public static function index(): void
    {
        // Only authenticated administrators may access this page.
        $currentUser = AuthMiddleware::requireRole('admin');

        $userId = (int) ($currentUser['id'] ?? 0);

        if ($userId < 1) {
            http_response_code(403);
            exit('Access denied.');
        }

        try {
            // Retrieve all recent customer orders.
            $orders = Order::getAllOrders();

            // Load application configuration.
            $appConfig = require dirname(__DIR__, 2)
                . '/config/app.php';

            // Display the admin order management page.
            require dirname(__DIR__, 2)
                . '/app/Views/admin/orders.php';

        } catch (Throwable $exception) {
            error_log(
                'SecureCart admin order error: ' .
                $exception->getMessage()
            );

            http_response_code(500);
            exit('Unable to load customer orders. Please try again later.');
        }
    }

        /**
     * Process an administrator's order status update.
     */
    public static function update(): void
    {
        $currentUser = AuthMiddleware::requireRole('admin');

        $adminId = (int) ($currentUser['id'] ?? 0);

        if ($adminId < 1) {
            http_response_code(403);
            exit('Access denied.');
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        try {
            if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
                http_response_code(419);
                exit('Invalid security token. Please refresh the page and try again.');
            }

            $orderId = filter_var(
                $_POST['order_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $newStatus = $_POST['status'] ?? null;

            if ($orderId === false || $orderId === null || !is_string($newStatus)) {
                http_response_code(422);
                exit('Invalid order information.');
            }

            Order::updateStatus(
                $orderId,
                $newStatus,
                $adminId
            );

            header(
                'Location: ' .
                rtrim($GLOBALS['appConfig']['base_url'], '/') .
                '/admin/orders?updated=1'
            );
            exit;

        } catch (InvalidArgumentException $exception) {
            http_response_code(422);
            exit('The requested order status change is not permitted.');

        } catch (Throwable $exception) {
            error_log(
                'SecureCart order status update error: ' .
                $exception->getMessage()
            );

            http_response_code(500);
            exit('Unable to update the order status. Please try again later.');
        }
    }
    /**
     * Update an order's manual payment status.
     */
    public static function updatePayment(): void
    {
        $currentUser = AuthMiddleware::requireRole('admin');
        $adminId = (int) ($currentUser['id'] ?? 0);

        if ($adminId < 1) {
            http_response_code(403);
            exit('Access denied.');
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        try {
            if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
                http_response_code(419);
                exit('Invalid security token. Please refresh the page and try again.');
            }

            $orderId = filter_var(
                $_POST['order_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $newPaymentStatus = $_POST['payment_status'] ?? null;

            if (
                $orderId === false ||
                $orderId === null ||
                !is_string($newPaymentStatus)
            ) {
                http_response_code(422);
                exit('Invalid payment information.');
            }

            Order::updatePaymentStatus(
                $orderId,
                $newPaymentStatus,
                $adminId
            );

            header(
                'Location: ' .
                rtrim($GLOBALS['appConfig']['base_url'], '/') .
                '/admin/orders?payment_updated=1'
            );
            exit;

        } catch (InvalidArgumentException $exception) {
            http_response_code(422);
            exit('The requested payment status change is not permitted.');

        } catch (Throwable $exception) {
            error_log(
                'SecureCart payment status update error: ' .
                $exception->getMessage()
            );

            http_response_code(500);
            exit('Unable to update the payment status. Please try again later.');
        }
    }


    private function __construct()
    {
    }
}
