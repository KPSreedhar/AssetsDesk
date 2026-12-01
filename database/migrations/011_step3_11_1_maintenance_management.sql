-- Step 3.11.1: Maintenance Register & Vendor Assignment
-- Safe for existing installations. The initial schema already defines this table;
-- CREATE IF NOT EXISTS also supports databases where the table was not created yet.
CREATE TABLE IF NOT EXISTS asset_maintenance (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 asset_id BIGINT UNSIGNED NOT NULL,
 vendor_id BIGINT UNSIGNED NULL,
 reported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 sent_at DATE NULL,
 received_at DATE NULL,
 issue_description TEXT NOT NULL,
 status ENUM('Reported','SentToVendor','InProgress','WaitingForParts','Completed','Cancelled') NOT NULL DEFAULT 'Reported',
 repair_cost DECIMAL(14,2) NOT NULL DEFAULT 0,
 warranty_claim TINYINT(1) NOT NULL DEFAULT 0,
 resolution TEXT NULL,
 created_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_maint_asset FOREIGN KEY(asset_id) REFERENCES assets(id),
 CONSTRAINT fk_maint_vendor FOREIGN KEY(vendor_id) REFERENCES vendors(id) ON DELETE SET NULL,
 CONSTRAINT fk_maint_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_maint_status(status),
 INDEX idx_maint_asset(asset_id),
 INDEX idx_maint_vendor(vendor_id)
) ENGINE=InnoDB;

INSERT IGNORE INTO permissions(permission_key,description)
VALUES ('maintenance.manage','Create and manage asset maintenance requests and repairs');

INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='maintenance.manage'
WHERE r.name='Super Admin';
