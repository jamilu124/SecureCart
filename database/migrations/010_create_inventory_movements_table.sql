CREATE TABLE inventory_movements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    product_id BIGINT UNSIGNED NOT NULL,
    performed_by BIGINT UNSIGNED NULL,

    movement_type ENUM(
        'stock_in',
        'stock_out',
        'adjustment',
        'sale',
        'return'
    ) NOT NULL,

    quantity_change BIGINT NOT NULL,
    quantity_before BIGINT UNSIGNED NOT NULL,
    quantity_after BIGINT UNSIGNED NOT NULL,

    reason VARCHAR(255) NOT NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_inventory_product (product_id),
    INDEX idx_inventory_user (performed_by),
    INDEX idx_inventory_created (created_at),

    CONSTRAINT chk_inventory_quantity_change
        CHECK (quantity_change <> 0),

    CONSTRAINT chk_inventory_quantity_balance
        CHECK (
            CAST(quantity_before AS SIGNED) + quantity_change
            = quantity_after
        ),

    CONSTRAINT fk_inventory_product
        FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT fk_inventory_user
        FOREIGN KEY (performed_by)
        REFERENCES users(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;