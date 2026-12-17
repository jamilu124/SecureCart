<?php

declare(strict_types=1);

/**
 * SecureCart Order Controller
 *
 * Handles customer order history.
 */

final class OrderController
{
    /**
     * Display the authenticated customer's order history.
     */
    public static function index(): void
    {
        // Only authenticated customers may access order history.
        $currentUser = AuthMiddleware::requireRole('customer');

        $userId = (int) ($currentUser['id'] ?? 0);

        if ($userId < 1) {
            http_response_code(403);
            exit('Access denied.');
        }

        try {
            // Retrieve only this customer's orders.
            $orders = Order::getOrdersForUser($userId);

            // Load application configuration.
            $appConfig = require dirname(__DIR__, 2)
                . '/config/app.php';

            // Display the order history page.
            require dirname(__DIR__)
                . '/Views/customer/orders.php';

        } catch (Throwable $exception) {
            ActivityLogger::log(
                'order.history.failed',
                'Customer order history could not be loaded.',
                $userId,
                'warning'
            );

            error_log(
                'SecureCart order history error: ' .
                $exception->getMessage()
            );

            http_response_code(500);
            exit('Unable to load your order history. Please try again later.');
        }
    }

    private function __construct()
    {
    }
}
