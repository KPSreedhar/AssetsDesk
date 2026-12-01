-- Step 3.9.3: Goods Receiving Management
-- Apply once to an existing IT Asset Manager 2.0 database after migration 009.

ALTER TABLE purchase_orders
    MODIFY status ENUM('Draft','Pending','Approved','PartiallyReceived','Received','Cancelled','PartiallyReceivedClosed') NOT NULL DEFAULT 'Draft',
    ADD COLUMN closure_reason VARCHAR(500) NULL AFTER cancelled_by,
    ADD COLUMN closed_at DATETIME NULL AFTER closure_reason,
    ADD COLUMN closed_by BIGINT UNSIGNED NULL AFTER closed_at,
    ADD CONSTRAINT fk_po_closed_by FOREIGN KEY (closed_by) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE purchase_order_items
    ADD COLUMN closed_quantity INT UNSIGNED NOT NULL DEFAULT 0 AFTER received_quantity;

CREATE TABLE goods_receipts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    receipt_number VARCHAR(80) NOT NULL UNIQUE,
    purchase_order_id BIGINT UNSIGNED NOT NULL,
    received_date DATE NOT NULL,
    delivery_note_number VARCHAR(120) NULL,
    invoice_number VARCHAR(100) NULL,
    invoice_date DATE NULL,
    remarks TEXT NULL,
    received_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_gr_po FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders(id),
    CONSTRAINT fk_gr_user FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_gr_po (purchase_order_id),
    INDEX idx_gr_date (received_date)
) ENGINE=InnoDB;

CREATE TABLE goods_receipt_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    goods_receipt_id BIGINT UNSIGNED NOT NULL,
    purchase_order_item_id BIGINT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    track_as_asset TINYINT(1) NOT NULL DEFAULT 0,
    category_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_gri_receipt FOREIGN KEY (goods_receipt_id) REFERENCES goods_receipts(id),
    CONSTRAINT fk_gri_po_item FOREIGN KEY (purchase_order_item_id) REFERENCES purchase_order_items(id),
    CONSTRAINT fk_gri_category FOREIGN KEY (category_id) REFERENCES asset_categories(id) ON DELETE SET NULL,
    INDEX idx_gri_po_item (purchase_order_item_id)
) ENGINE=InnoDB;

ALTER TABLE assets
    ADD COLUMN goods_receipt_item_id BIGINT UNSIGNED NULL AFTER purchase_order_item_id,
    ADD CONSTRAINT fk_asset_goods_receipt_item FOREIGN KEY (goods_receipt_item_id) REFERENCES goods_receipt_items(id) ON DELETE SET NULL;
