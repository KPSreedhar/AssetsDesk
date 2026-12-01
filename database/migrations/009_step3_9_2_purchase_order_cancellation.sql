-- Step 3.9.2 enhancement: auditable cancellation for approved purchase orders.
-- Apply once to an existing IT Asset Manager 2.0 database.
ALTER TABLE purchase_orders
    ADD COLUMN cancellation_reason VARCHAR(500) NULL AFTER notes,
    ADD COLUMN cancellation_notes TEXT NULL AFTER cancellation_reason,
    ADD COLUMN cancelled_at DATETIME NULL AFTER cancellation_notes,
    ADD COLUMN cancelled_by BIGINT UNSIGNED NULL AFTER cancelled_at,
    ADD CONSTRAINT fk_po_cancelled_by FOREIGN KEY (cancelled_by) REFERENCES users(id) ON DELETE SET NULL;
