<?php

declare(strict_types=1);

/**
 * SecureCart Order Model
 *
 * Handles secure order creation and inventory updates.
 */
final class Order
{
    /**
     * Create an order from the customer's active cart.
     *
     * Order creation, stock deduction, inventory recording,
     * and cart conversion happen in one database transaction.
     */
    public static function createFromCart(
    int $userId,
    array $delivery,
    string $paymentMethod
): array {
        if ($userId < 1) {
            throw new InvalidArgumentException('Invalid customer.');
        }

        $paymentMethod = trim($paymentMethod);

if (!in_array(
    $paymentMethod,
    ['bank_transfer', 'cod'],
    true
)) {
    throw new InvalidArgumentException(
        'Please select a valid payment method.'
    );
}

        $recipientName = self::validateText(
            $delivery['recipient_name'] ?? null,
            100,
            'Recipient name'
        );

        $phone = self::validateText(
            $delivery['phone'] ?? null,
            30,
            'Phone number'
        );

        $address = self::validateText(
            $delivery['delivery_address'] ?? null,
            10000,
            'Delivery address'
        );

        $city = self::validateText(
            $delivery['city'] ?? null,
            100,
            'City'
        );

        $postalCode = self::validateText(
            $delivery['postal_code'] ?? null,
            20,
            'Postal code'
        );

        $notes = $delivery['order_notes'] ?? null;

        if ($notes !== null && !is_string($notes)) {
            throw new InvalidArgumentException('Invalid order notes.');
        }

        $notes = $notes !== null ? trim($notes) : null;

        if ($notes === '') {
            $notes = null;
        }

        if ($notes !== null && mb_strlen($notes, 'UTF-8') > 2000) {
            throw new InvalidArgumentException('Order notes are too long.');
        }

        $db = Database::connect();

        try {
            $db->beginTransaction();

            // Lock the customer's active cart.
            $cartQuery = $db->prepare(
                "SELECT id
                 FROM carts
                 WHERE user_id = :user_id
                   AND status = 'active'
                 FOR UPDATE"
            );

            $cartQuery->execute(['user_id' => $userId]);
            $cart = $cartQuery->fetch();

            if (!$cart) {
                throw new RuntimeException('Your cart is empty.');
            }

            $cartId = (int) $cart['id'];

            // Lock cart items in a consistent product order.
            $itemsQuery = $db->prepare(
                "SELECT product_id, quantity
                 FROM cart_items
                 WHERE cart_id = :cart_id
                 ORDER BY product_id ASC
                 FOR UPDATE"
            );

            $itemsQuery->execute(['cart_id' => $cartId]);
            $cartItems = $itemsQuery->fetchAll();

            if (!$cartItems) {
                throw new RuntimeException('Your cart is empty.');
            }

            $subtotalCents = 0;
            $orderItems = [];

            // Lock each product and verify its current price and stock.
            $productQuery = $db->prepare(
                "SELECT id, name, price, stock_quantity, is_active
                 FROM products
                 WHERE id = :product_id
                 FOR UPDATE"
            );

            foreach ($cartItems as $cartItem) {
                $productId = (int) $cartItem['product_id'];
                $quantity = (int) $cartItem['quantity'];

                $productQuery->execute([
                    'product_id' => $productId,
                ]);

                $product = $productQuery->fetch();

                if (!$product || !(bool) $product['is_active']) {
                    throw new RuntimeException(
                        'A product in your cart is no longer available.'
                    );
                }

                $stockBefore = (int) $product['stock_quantity'];

                if ($quantity < 1 || $quantity > $stockBefore) {
                    throw new RuntimeException(
                        'There is insufficient stock for ' .
                        $product['name'] . '.'
                    );
                }

                $unitPriceCents = self::toCents($product['price']);

                if (
                    $unitPriceCents > intdiv(PHP_INT_MAX, $quantity)
                ) {
                    throw new RuntimeException(
                        'The order amount is too large.'
                    );
                }

                $lineTotalCents = $unitPriceCents * $quantity;

                if ($subtotalCents > PHP_INT_MAX - $lineTotalCents) {
                    throw new RuntimeException(
                        'The order total is too large.'
                    );
                }

                $subtotalCents += $lineTotalCents;

                $orderItems[] = [
                    'product_id' => $productId,
                    'product_name' => $product['name'],
                    'unit_price' => self::fromCents($unitPriceCents),
                    'quantity' => $quantity,
                    'line_total' => self::fromCents($lineTotalCents),
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockBefore - $quantity,
                    'quantity_change' => -$quantity,
                ];
            }

            // Free delivery: shipping is always calculated server-side.
            $shippingFeeCents = 0;
            $totalCents = $subtotalCents;

            $orderNumber = 'SC-' .
                date('Ymd') . '-' .
                strtoupper(bin2hex(random_bytes(8)));

            // Create the order.
            $orderQuery = $db->prepare(
                "INSERT INTO orders (
                    user_id,
                    order_number,
                    status,
                    payment_method,
                    payment_status,
                    subtotal,
                    shipping_fee,
                    total,
                    recipient_name,
                    phone,
                    delivery_address,
                    city,
                    postal_code,
                    order_notes
                ) VALUES (
                    :user_id,
                    :order_number,
                    'pending',
                    :payment_method,
                    'unpaid',
                    :subtotal,
                    :shipping_fee,
                    :total,
                    :recipient_name,
                    :phone,
                    :delivery_address,
                    :city,
                    :postal_code,
                    :order_notes
                )"
            );

            $orderQuery->execute([
                'user_id' => $userId,
                'order_number' => $orderNumber,
                'payment_method' => $paymentMethod,
                'subtotal' => self::fromCents($subtotalCents),
                'shipping_fee' => self::fromCents($shippingFeeCents),
                'total' => self::fromCents($totalCents),
                'recipient_name' => $recipientName,
                'phone' => $phone,
                'delivery_address' => $address,
                'city' => $city,
                'postal_code' => $postalCode,
                'order_notes' => $notes,
            ]);

            $orderId = (int) $db->lastInsertId();

            // Prepare reusable statements.
            $orderItemQuery = $db->prepare(
                "INSERT INTO order_items (
                    order_id,
                    product_id,
                    product_name,
                    unit_price,
                    quantity,
                    line_total
                ) VALUES (
                    :order_id,
                    :product_id,
                    :product_name,
                    :unit_price,
                    :quantity,
                    :line_total
                )"
            );

            $stockQuery = $db->prepare(
                "UPDATE products
                 SET stock_quantity = :stock_after,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :product_id
                   AND stock_quantity = :stock_before"
            );

            $movementQuery = $db->prepare(
                "INSERT INTO inventory_movements (
                    product_id,
                    performed_by,
                    movement_type,
                    quantity_change,
                    quantity_before,
                    quantity_after,
                    reason
                ) VALUES (
                    :product_id,
                    :performed_by,
                    'sale',
                    :quantity_change,
                    :quantity_before,
                    :quantity_after,
                    :reason
                )"
            );

            foreach ($orderItems as $item) {
                $orderItemQuery->execute([
                    'order_id' => $orderId,
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'unit_price' => $item['unit_price'],
                    'quantity' => $item['quantity'],
                    'line_total' => $item['line_total'],
                ]);

                $stockQuery->execute([
                    'stock_after' => $item['stock_after'],
                    'product_id' => $item['product_id'],
                    'stock_before' => $item['stock_before'],
                ]);

                if ($stockQuery->rowCount() !== 1) {
                    throw new RuntimeException(
                        'Product stock could not be updated.'
                    );
                }

                $movementQuery->execute([
                    'product_id' => $item['product_id'],
                    'performed_by' => $userId,
                    'quantity_change' => $item['quantity_change'],
                    'quantity_before' => $item['stock_before'],
                    'quantity_after' => $item['stock_after'],
                    'reason' => 'Customer order ' . $orderNumber,
                ]);
            }

            // Convert the completed cart.
            $convertCartQuery = $db->prepare(
                "UPDATE carts
                 SET status = 'converted',
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :cart_id
                   AND user_id = :user_id
                   AND status = 'active'"
            );

            $convertCartQuery->execute([
                'cart_id' => $cartId,
                'user_id' => $userId,
            ]);

            if ($convertCartQuery->rowCount() !== 1) {
                throw new RuntimeException(
                    'The shopping cart could not be completed.'
                );
            }

            // Record the event using the same database connection.
            ActivityLogger::log(
                'order.created',
                'Order ' . $orderNumber . ' was created.',
                $userId,
                'info'
            );

            $db->commit();

            return [
                'id' => $orderId,
                'order_number' => $orderNumber,
                'payment_method' => $paymentMethod,
                'subtotal' => self::fromCents($subtotalCents),
                'shipping_fee' => '0.00',
                'total' => self::fromCents($totalCents),
                'status' => 'pending',
                'payment_status' => 'unpaid',
            ];

        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            throw $exception;
        }
    }
    /**
     * Retrieve recent orders belonging to one customer.
     *
     * A customer can only retrieve their own orders.
     */
    public static function getOrdersForUser(int $userId): array
    {
        if ($userId < 1) {
            return [];
        }

        $db = Database::connect();

        $query = $db->prepare(
            "SELECT
                id,
                order_number,
                status,
                payment_status,
                payment_method,
                subtotal,
                shipping_fee,
                total,
                created_at
             FROM orders
             WHERE user_id = :user_id
             ORDER BY created_at DESC, id DESC
             LIMIT 50"
        );

        $query->execute([
            'user_id' => $userId,
        ]);

        return $query->fetchAll();
    }


/**
 * Retrieve recent orders for the admin order management page.
 *
 * Includes customer information for each order.
 */
public static function getAllOrders(): array
{
    $db = Database::connect();

    $query = $db->query(
        "SELECT
            o.id,
            o.user_id,
            o.order_number,
            o.status,
            o.payment_status,
            o.subtotal,
            o.shipping_fee,
            o.total,
            o.recipient_name,
            o.phone,
            o.city,
            o.created_at,
            u.full_name AS customer_name,
            u.email AS customer_email
         FROM orders o
         INNER JOIN users u ON u.id = o.user_id
         ORDER BY o.created_at DESC, o.id DESC
         LIMIT 100"
    );

    return $query->fetchAll();
}

/**
 * Update an order's delivery status securely.
 *
 * Only forward status transitions are permitted.
 */

public static function updateStatus(
    int $orderId,
    string $newStatus,
    int $adminId
): bool {
    $allowedTransitions = [
        'pending' => ['processing', 'cancelled'],
        'processing' => ['shipped'],
        'shipped' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];

    if ($orderId < 1 || $adminId < 1) {
        throw new InvalidArgumentException(
            'Invalid order or administrator ID.'
        );
    }

    if (!array_key_exists($newStatus, $allowedTransitions)) {
        throw new InvalidArgumentException('Invalid order status.');
    }

    $db = Database::connect();

    try {
        $db->beginTransaction();

        $statement = $db->prepare(
            "SELECT id, order_number, status
             FROM orders
             WHERE id = :id
             FOR UPDATE"
        );

        $statement->execute(['id' => $orderId]);
        $order = $statement->fetch();

        if (!$order) {
            throw new RuntimeException('Order not found.');
        }

        $currentStatus = $order['status'];

        if (!in_array(
            $newStatus,
            $allowedTransitions[$currentStatus] ?? [],
            true
        )) {
            throw new InvalidArgumentException(
                'This order status transition is not permitted.'
            );
        }

        // Restore inventory when cancelling a pending order.
        if ($newStatus === 'cancelled') {
            $itemsStatement = $db->prepare(
                "SELECT product_id, quantity
                 FROM order_items
                 WHERE order_id = :order_id
                 ORDER BY product_id
                 FOR UPDATE"
            );

            $itemsStatement->execute([
                'order_id' => $orderId,
            ]);

            $items = $itemsStatement->fetchAll();

            if (!$items) {
                throw new RuntimeException(
                    'Cannot cancel an order without order items.'
                );
            }

            $productStatement = $db->prepare(
                "SELECT id, stock_quantity
                 FROM products
                 WHERE id = :product_id
                 FOR UPDATE"
            );

            $stockUpdate = $db->prepare(
                "UPDATE products
                 SET stock_quantity = :new_stock
                 WHERE id = :product_id"
            );

            $movementInsert = $db->prepare(
                "INSERT INTO inventory_movements (
                    product_id,
                    performed_by,
                    movement_type,
                    quantity_change,
                    quantity_before,
                    quantity_after,
                    reason
                ) VALUES (
                    :product_id,
                    :performed_by,
                    'return',
                    :quantity_change,
                    :quantity_before,
                    :quantity_after,
                    :reason
                )"
            );

            foreach ($items as $item) {
                $productId = (int) $item['product_id'];
                $quantity = (int) $item['quantity'];

                if ($productId < 1 || $quantity < 1) {
                    throw new RuntimeException(
                        'Invalid order item information.'
                    );
                }

                $productStatement->execute([
                    'product_id' => $productId,
                ]);

                $product = $productStatement->fetch();

                if (!$product) {
                    throw new RuntimeException(
                        'A product belonging to this order could not be found.'
                    );
                }

                $stockBefore = (int) $product['stock_quantity'];

                // products.stock_quantity is INT UNSIGNED.
                if ($stockBefore > 4294967295 - $quantity) {
                    throw new RuntimeException(
                        'Restoring this inventory would exceed the stock limit.'
                    );
                }

                $stockAfter = $stockBefore + $quantity;

                $stockUpdate->execute([
                    'new_stock' => $stockAfter,
                    'product_id' => $productId,
                ]);

                $movementInsert->execute([
                    'product_id' => $productId,
                    'performed_by' => $adminId,
                    'quantity_change' => $quantity,
                    'quantity_before' => $stockBefore,
                    'quantity_after' => $stockAfter,
                    'reason' => 'Cancelled order ' .
                        $order['order_number'] .
                        '; inventory restored.',
                ]);
            }
        }

        // Update the order status.
        $update = $db->prepare(
            "UPDATE orders
             SET status = :status
             WHERE id = :id"
        );

        $update->execute([
            'status' => $newStatus,
            'id' => $orderId,
        ]);

        ActivityLogger::log(
            'order.status_updated',
            'Order ' . $order['order_number'] .
            ' status changed from ' . $currentStatus .
            ' to ' . $newStatus . '.',
            $adminId
        );

        $db->commit();

        return true;

    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        throw $exception;
    }
}


/**
 * Verify or reject an unpaid order payment.
 */
public static function updatePaymentStatus(
    int $orderId,
    string $newPaymentStatus,
    int $adminId
): bool {
    $allowedStatuses = ['paid', 'failed'];

    if ($orderId < 1 || $adminId < 1) {
        throw new InvalidArgumentException(
            'Invalid order or administrator ID.'
        );
    }

    if (!in_array($newPaymentStatus, $allowedStatuses, true)) {
        throw new InvalidArgumentException(
            'Invalid payment status.'
        );
    }

    $db = Database::connect();

    try {
        $db->beginTransaction();

        $statement = $db->prepare(
            "SELECT id, order_number, status, payment_status
             FROM orders
             WHERE id = :id
             FOR UPDATE"
        );

        $statement->execute(['id' => $orderId]);
        $order = $statement->fetch();

        if (!$order) {
            throw new RuntimeException('Order not found.');
        }

        if ($order['status'] === 'cancelled') {
            throw new InvalidArgumentException(
                'Payment cannot be verified for a cancelled order.'
            );
        }

        if ($order['payment_status'] !== 'unpaid') {
            throw new InvalidArgumentException(
                'Only unpaid orders can be updated.'
            );
        }

        $update = $db->prepare(
            "UPDATE orders
             SET payment_status = :payment_status
             WHERE id = :id"
        );

        $update->execute([
            'payment_status' => $newPaymentStatus,
            'id' => $orderId,
        ]);

        ActivityLogger::log(
            'order.payment_updated',
            'Order ' . $order['order_number'] .
            ' payment status changed from unpaid to ' .
            $newPaymentStatus . '.',
            $adminId
        );

        $db->commit();

        return true;

    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        throw $exception;
    }
}


public static function findByOrderNumberForUser(
    string $orderNumber,
    int $userId
): ?array {
    if ($userId < 1) {
        return null;
    }

    if (
        !preg_match(
            '/\ASC-[0-9]{8}-[A-F0-9]{16}\z/',
            $orderNumber
        )
    ) {
        return null;
    }

    $db = Database::connect();

    $query = $db->prepare(
        "SELECT
            order_number,
            recipient_name,
            total,
            shipping_fee,
            status,
            payment_status,
            payment_method,
            created_at
         FROM orders
         WHERE order_number = :order_number
           AND user_id = :user_id
         LIMIT 1"
    );

    $query->execute([
        'order_number' => $orderNumber,
        'user_id' => $userId,
    ]);

    $order = $query->fetch();

    return $order ?: null;
}

    /**
     * Validate a required text field.
     */
    private static function validateText(
        mixed $value,
        int $maximumLength,
        string $fieldName
    ): string {
        if (!is_string($value)) {
            throw new InvalidArgumentException(
                $fieldName . ' is required.'
            );
        }

        $value = trim($value);

        if (
            $value === '' ||
            mb_strlen($value, 'UTF-8') > $maximumLength
        ) {
            throw new InvalidArgumentException(
                'Please enter a valid ' . strtolower($fieldName) . '.'
            );
        }

        return $value;
    }

    /**
     * Convert a database decimal price into integer cents.
     */
    private static function toCents(string $amount): int
    {
        if (!preg_match('/\A([0-9]{1,10})\.([0-9]{2})\z/', $amount, $matches)) {
            throw new RuntimeException('Invalid product price.');
        }

        return ((int) $matches[1] * 100) + (int) $matches[2];
    }

    /**
     * Convert integer cents into a database decimal string.
     */
    private static function fromCents(int $cents): string
    {
        return intdiv($cents, 100) . '.' .
            str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    private function __construct()
    {
    }
}
