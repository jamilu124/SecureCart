<?php

declare(strict_types=1);

/**
 * SecureCart Product Model
 *
 * Handles database operations for products.
 */
final class Product
{
    /**
     * Retrieve products, optionally including inactive products.
     */
    public static function getAll(bool $includeInactive = true): array
    {
        $db = Database::connect();

        $sql = "
            SELECT
                id,
                name,
                slug,
                description,
                price,
                stock_quantity,
                image_path,
                is_active,
                created_at,
                updated_at
            FROM products
        ";

        if (!$includeInactive) {
            $sql .= " WHERE is_active = 1";
        }

        $sql .= " ORDER BY created_at DESC, id DESC";

        $query = $db->prepare($sql);
        $query->execute();

        return $query->fetchAll();
    }

    /**
     * Find one product using its database ID.
     */
    public static function findById(int $id): ?array
    {
        if ($id < 1) {
            return null;
        }

        $db = Database::connect();

        $query = $db->prepare(
            "SELECT
                id,
                name,
                slug,
                description,
                price,
                stock_quantity,
                image_path,
                is_active,
                created_at,
                updated_at
             FROM products
             WHERE id = :id
             LIMIT 1"
        );

        $query->execute([
            'id' => $id,
        ]);

        $product = $query->fetch();

        return $product ?: null;
    }

    /**
     * Create a new product.
     *
     * Returns the new product ID.
     */
    public static function create(array $data): int
    {
        $db = Database::connect();

        $query = $db->prepare(
            "INSERT INTO products (
                name,
                slug,
                description,
                price,
                stock_quantity,
                image_path,
                is_active,
                created_at,
                updated_at
            ) VALUES (
                :name,
                :slug,
                :description,
                :price,
                :stock_quantity,
                :image_path,
                :is_active,
                CURRENT_TIMESTAMP,
                CURRENT_TIMESTAMP
            )"
        );

        $query->execute([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'stock_quantity' => $data['stock_quantity'],
            'image_path' => $data['image_path'] ?? null,
            'is_active' => isset($data['is_active'])
                ? (int) $data['is_active']
                : 1,
        ]);

        return (int) $db->lastInsertId();
    }

    /**
     * Update an existing product.
     */
    public static function update(int $id, array $data): bool
    {
        if ($id < 1) {
            return false;
        }

        $db = Database::connect();

        $query = $db->prepare(
            "UPDATE products
             SET
                name = :name,
                slug = :slug,
                description = :description,
                price = :price,
                stock_quantity = :stock_quantity,
                image_path = :image_path,
                updated_at = CURRENT_TIMESTAMP
             WHERE id = :id
             LIMIT 1"
        );

        $query->execute([
            'id' => $id,
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'stock_quantity' => $data['stock_quantity'],
            'image_path' => $data['image_path'] ?? null,
        ]);

        // Confirm that the product exists even if no values changed.
        if ($query->rowCount() > 0) {
            return true;
        }

        return self::findById($id) !== null;
    }

    /**
     * Activate or deactivate a product.
     */
    public static function setActive(int $id, bool $active): bool
    {
        if ($id < 1) {
            return false;
        }

        $db = Database::connect();

        $query = $db->prepare(
            "UPDATE products
             SET
                is_active = :is_active,
                updated_at = CURRENT_TIMESTAMP
             WHERE id = :id
             LIMIT 1"
        );

        $query->execute([
            'id' => $id,
            'is_active' => $active ? 1 : 0,
        ]);

        // Return true if changed, or if the product already has this status.
        if ($query->rowCount() > 0) {
            return true;
        }

        $product = self::findById($id);

        return $product !== null &&
            (int) $product['is_active'] === ($active ? 1 : 0);
    }

    /**
     * Remove the image reference from a product.
     *
     * Returns true if the product exists and the database
     * operation succeeds.
     */
    public static function clearImage(int $id): bool
    {
        if ($id < 1) {
            return false;
        }

        $db = Database::connect();

        $query = $db->prepare(
            "UPDATE products
             SET
                image_path = NULL,
                updated_at = CURRENT_TIMESTAMP
             WHERE id = :id
             LIMIT 1"
        );

        $query->execute([
            'id' => $id,
        ]);

        // Confirm the product still exists, even if its image
        // was already NULL.
        return self::findById($id) !== null;
    }

}
