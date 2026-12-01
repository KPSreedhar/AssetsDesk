-- Step 3.9.1: Vendor Management
-- Apply once to an existing IT Asset Manager 2.0 database.
ALTER TABLE vendors
    ADD COLUMN gst_number VARCHAR(20) NULL AFTER phone,
    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER notes,
    ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;
