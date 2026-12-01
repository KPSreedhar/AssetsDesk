-- Step 3.9.2: Purchase Order Management
-- Apply once to an existing IT Asset Manager 2.0 database.
ALTER TABLE purchase_order_items
    ADD COLUMN tax_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER unit_price;
