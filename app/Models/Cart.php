<?php

declare(strict_types=1);

/**
 * SecureCart Cart Model
 *
 * Handles customer shopping carts and cart items.
 */
final class Cart
{
    /**
     * Retrieve an existing active cart or create one.
     */
    public static function getOrCreateActive(int $userId): int
    {
        if ($userId < 1) {
            throw new InvalidArgumentException('Invalid user ID.');
        }

        $db = Database::connect();

        $db->beginTransaction();

        try {
            $query = $db->prepare(
                "SELECT id
                 FROM carts
                 WHERE user_id = :user_id
                   AND status = 'active'
                 ORDER BY id DESC
                 LIMIT 1
                 FOR UPDATE"
            );

            $query->execute([
                'user_id' => $userId,
            ]);

            $cartId = $query->fetchColumn();

            if ($cartId !== false) {
                $db->commit();

                return (int) $cartId;
            }

            $query = $db->prepare(
                "INSERT INTO carts (
                    user_id,
                    status,
                    created_at,
                    updated_at
                 ) VALUES (
                    :user_id,
                    'active',
                    CURRENT_TIMESTAMP,
                    CURRENT_TIMESTAMP
                 )"
            );

            $query->execute([
                'user_id' => $userId,
            ]);

            $cartId = (int) $db->lastInsertId();

            $db->commit();

            return $cartId;
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Retrieve all items belonging to a cart.
     */
    public static function getItems(int $cartId): array
    {
        if ($cartId < 1) {
            return [];
        }

        $db = Database::connect();

        $query = $db->prepare(
            "SELECT
                ci.id AS cart_item_id,
                ci.cart_id,
                ci.product_id,
                ci.quantity,
                p.name,
                p.slug,
                p.description,
                p.price,
                p.stock_quantity,
                p.image_path,
                p.is_active
             FROM cart_items ci
             INNER JOIN products p
                ON p.id = ci.product_id
             WHERE ci.cart_id = :cart_id
             ORDER BY ci.created_at DESC, ci.id DESC"
        );

        $query->execute([
            'cart_id' => $cartId,
        ]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Add a product to an active shopping cart.
     *
     * Checks product availability and stock while
     * protecting the operation with a transaction.
     */
    public static function addItem(
        int $cartId,
        int $productId,
        int $quantity
    ): bool {
        if ($cartId < 1 || $productId < 1 || $quantity < 1) {
            throw new InvalidArgumentException(
                'Invalid cart, product, or quantity.'
            );
        }

        $db = Database::connect();

        $db->beginTransaction();

        try {
            // Lock and verify the active cart.
            $query = $db->prepare(
                "SELECT id
                 FROM carts
                 WHERE id = :cart_id
                   AND status = 'active'
                 LIMIT 1
                 FOR UPDATE"
            );

            $query->execute([
                'cart_id' => $cartId,
            ]);

            if ($query->fetchColumn() === false) {
                throw new RuntimeException(
                    'Active shopping cart not found.'
                );
            }

            // Lock the product and check availability.
            $query = $db->prepare(
                "SELECT stock_quantity, is_active
                 FROM products
                 WHERE id = :product_id
                 LIMIT 1
                 FOR UPDATE"
            );

            $query->execute([
                'product_id' => $productId,
            ]);

            $product = $query->fetch(PDO::FETCH_ASSOC);

            if (!$product || (int) $product['is_active'] !== 1) {
                throw new RuntimeException(
                    'This product is unavailable.'
                );
            }

            $availableStock = (int) $product['stock_quantity'];

            if ($quantity > $availableStock) {
                throw new RuntimeException(
                    'Requested quantity exceeds available stock.'
                );
            }

            // Check whether this product is already in the cart.
            $query = $db->prepare(
                "SELECT id, quantity
                 FROM cart_items
                 WHERE cart_id = :cart_id
                   AND product_id = :product_id
                 LIMIT 1
                 FOR UPDATE"
            );

            $query->execute([
                'cart_id' => $cartId,
                'product_id' => $productId,
            ]);

            $existingItem = $query->fetch(PDO::FETCH_ASSOC);

            if ($existingItem !== false) {
                $currentQuantity = (int) $existingItem['quantity'];

                if ($currentQuantity > $availableStock - $quantity) {
                    throw new RuntimeException(
                        'Total cart quantity exceeds available stock.'
                    );
                }

                $query = $db->prepare(
                    "UPDATE cart_items
                     SET
                        quantity = :quantity,
                        updated_at = CURRENT_TIMESTAMP
                     WHERE id = :id
                       AND cart_id = :cart_id"
                );

                $query->execute([
                    'quantity' => $currentQuantity + $quantity,
                    'id' => (int) $existingItem['id'],
                    'cart_id' => $cartId,
                ]);
            } else {
                $query = $db->prepare(
                    "INSERT INTO cart_items (
                        cart_id,
                        product_id,
                        quantity,
                        created_at,
                        updated_at
                     ) VALUES (
                        :cart_id,
                        :product_id,
                        :quantity,
                        CURRENT_TIMESTAMP,
                        CURRENT_TIMESTAMP
                     )"
                );

                $query->execute([
                    'cart_id' => $cartId,
                    'product_id' => $productId,
                    'quantity' => $quantity,
                ]);
            }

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
     * Update the quantity of an existing cart item.
     */
    public static function updateQuantity(
        int $cartId,
        int $cartItemId,
        int $quantity
    ): bool {
        if ($cartId < 1 || $cartItemId < 1 || $quantity < 1) {
            throw new InvalidArgumentException(
                'Invalid cart item or quantity.'
            );
        }

        $db = Database::connect();

        $db->beginTransaction();

        try {
            // Verify and lock the customer's active cart.
            $query = $db->prepare(
                "SELECT id
                 FROM carts
                 WHERE id = :cart_id
                   AND status = 'active'
                 LIMIT 1
                 FOR UPDATE"
            );

            $query->execute([
                'cart_id' => $cartId,
            ]);

            if ($query->fetchColumn() === false) {
                throw new RuntimeException(
                    'Active shopping cart not found.'
                );
            }

            // Lock the requested cart item and its product.
            $query = $db->prepare(
                "SELECT
                    ci.id,
                    p.stock_quantity,
                    p.is_active
                 FROM cart_items ci
                 INNER JOIN products p
                    ON p.id = ci.product_id
                 WHERE ci.id = :item_id
                   AND ci.cart_id = :cart_id
                 LIMIT 1
                 FOR UPDATE"
            );

            $query->execute([
                'item_id' => $cartItemId,
                'cart_id' => $cartId,
            ]);

            $item = $query->fetch(PDO::FETCH_ASSOC);

            if (!$item) {
                throw new RuntimeException(
                    'Cart item not found.'
                );
            }

            if ((int) $item['is_active'] !== 1) {
                throw new RuntimeException(
                    'This product is no longer available.'
                );
            }

            if ($quantity > (int) $item['stock_quantity']) {
                throw new RuntimeException(
                    'Requested quantity exceeds available stock.'
                );
            }

            $query = $db->prepare(
                "UPDATE cart_items
                 SET
                    quantity = :quantity,
                    updated_at = CURRENT_TIMESTAMP
                 WHERE id = :item_id
                   AND cart_id = :cart_id"
            );

            $query->execute([
                'quantity' => $quantity,
                'item_id' => $cartItemId,
                'cart_id' => $cartId,
            ]);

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
     * Remove an item from the customer's active cart.
     */
    public static function removeItem(
        int $cartId,
        int $cartItemId
    ): bool {
        if ($cartId < 1 || $cartItemId < 1) {
            throw new InvalidArgumentException(
                'Invalid cart or cart item ID.'
            );
        }

        $db = Database::connect();

        $db->beginTransaction();

        try {
            // Verify that the cart belongs to an active cart.
            $query = $db->prepare(
                "SELECT id
                 FROM carts
                 WHERE id = :cart_id
                   AND status = 'active'
                 LIMIT 1
                 FOR UPDATE"
            );

            $query->execute([
                'cart_id' => $cartId,
            ]);

            if ($query->fetchColumn() === false) {
                throw new RuntimeException(
                    'Active shopping cart not found.'
                );
            }

            // Delete only the item belonging to this cart.
            $query = $db->prepare(
                "DELETE FROM cart_items
                 WHERE id = :item_id
                   AND cart_id = :cart_id
                 LIMIT 1"
            );

            $query->execute([
                'item_id' => $cartItemId,
                'cart_id' => $cartId,
            ]);

            if ($query->rowCount() !== 1) {
                throw new RuntimeException(
                    'Cart item not found.'
                );
            }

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
     * Calculate the summary of an active shopping cart.
     */
    public static function getSummary(int $cartId): array
    {
        if ($cartId < 1) {
            throw new InvalidArgumentException(
                'Invalid cart ID.'
            );
        }

        $db = Database::connect();

        $query = $db->prepare(
            "SELECT
                COUNT(ci.id) AS total_items,
                COALESCE(SUM(ci.quantity), 0) AS total_quantity,
                COALESCE(
                    SUM(p.price * ci.quantity),
                    0.00
                ) AS subtotal
             FROM carts c
             LEFT JOIN cart_items ci
                ON ci.cart_id = c.id
             LEFT JOIN products p
                ON p.id = ci.product_id
             WHERE c.id = :cart_id
               AND c.status = 'active'
             GROUP BY c.id"
        );

        $query->execute([
            'cart_id' => $cartId,
        ]);

        $summary = $query->fetch(PDO::FETCH_ASSOC);

        if ($summary === false) {
            throw new RuntimeException(
                'Active shopping cart not found.'
            );
        }

        return [
            'total_items' => (int) $summary['total_items'],
            'total_quantity' => (int) $summary['total_quantity'],
            'subtotal' => (string) $summary['subtotal'],
        ];
    }


}
