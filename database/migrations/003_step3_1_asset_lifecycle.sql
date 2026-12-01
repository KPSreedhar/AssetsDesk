-- IT Asset Manager 2.0 | Step 3.1: Asset lifecycle foundation
-- Target database: it_asset_manager_2_0
-- MySQL 8.0.45 compatible. Take a phpMyAdmin export before running.
-- Run this migration ONCE. It adds columns to the existing assets table;
-- it does not drop, recreate, or modify existing asset records.

ALTER TABLE assets
    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1
        COMMENT '1 = active record; 0 = deactivated record',
    ADD COLUMN deactivated_at DATETIME NULL
        COMMENT 'Most recent deactivation timestamp',
    ADD COLUMN deactivated_by BIGINT UNSIGNED NULL
        COMMENT 'User who most recently deactivated this asset',
    ADD COLUMN deactivation_reason VARCHAR(500) NULL
        COMMENT 'Reason for the most recent deactivation';

ALTER TABLE assets
    ADD CONSTRAINT fk_assets_deactivated_by
        FOREIGN KEY (deactivated_by) REFERENCES users(id)
        ON DELETE SET NULL,
    ADD INDEX idx_assets_active_status (is_active, status),
    ADD INDEX idx_assets_deactivated_at (deactivated_at),
    ADD INDEX idx_assets_category_location (category_id, location_id),
    ADD INDEX idx_assets_vendor_purchase_date (vendor_id, purchase_date);

-- Ensure the permission exists even if a prior Step 2 permission seed differed.
INSERT IGNORE INTO permissions (permission_key, description)
VALUES ('assets.deactivate', 'Deactivate or reactivate assets while preserving their records and history');

-- IT Admin and Super Admin can deactivate/reactivate. IT Auditor remains read-only.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.permission_key = 'assets.deactivate'
WHERE r.name IN ('IT Admin', 'Super Admin');

-- Explicitly keep asset deletion exclusive to Super Admin.
DELETE rp
FROM role_permissions rp
JOIN roles r ON r.id = rp.role_id
JOIN permissions p ON p.id = rp.permission_id
WHERE r.name = 'IT Admin'
  AND p.permission_key = 'assets.delete';

UPDATE permissions
SET description = 'Permanently delete an asset record (Super Admin only; prefer retirement/archive when history exists)'
WHERE permission_key = 'assets.delete';
