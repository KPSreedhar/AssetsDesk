-- Step 3.12.2 to 3.12.6: encrypted licence details, allocations, history and renewals.
-- Run once against an existing Step 3.12.1 database.
ALTER TABLE software_licenses
  ADD COLUMN software_version VARCHAR(80) NULL AFTER software_name,
  ADD COLUMN edition VARCHAR(100) NULL AFTER software_version;

ALTER TABLE software_allocations
  ADD COLUMN asset_id BIGINT UNSIGNED NULL AFTER employee_id,
  ADD COLUMN released_by BIGINT UNSIGNED NULL AFTER allocated_by,
  ADD COLUMN release_reason VARCHAR(500) NULL AFTER revoked_at,
  ADD COLUMN allocation_notes TEXT NULL AFTER release_reason,
  ADD CONSTRAINT fk_sa_asset FOREIGN KEY(asset_id) REFERENCES assets(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_sa_released_by FOREIGN KEY(released_by) REFERENCES users(id) ON DELETE SET NULL,
  ADD INDEX idx_sa_asset(asset_id);

CREATE TABLE software_license_renewals (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 license_id BIGINT UNSIGNED NOT NULL,
 previous_expiry_date DATE NULL,
 new_expiry_date DATE NOT NULL,
 renewal_date DATE NOT NULL,
 renewal_cost DECIMAL(14,2) NOT NULL DEFAULT 0,
 vendor_id BIGINT UNSIGNED NULL,
 reference_number VARCHAR(120) NULL,
 notes TEXT NULL,
 created_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_slr_license FOREIGN KEY(license_id) REFERENCES software_licenses(id) ON DELETE CASCADE,
 CONSTRAINT fk_slr_vendor FOREIGN KEY(vendor_id) REFERENCES vendors(id) ON DELETE SET NULL,
 CONSTRAINT fk_slr_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_slr_license_date(license_id,renewal_date)
) ENGINE=InnoDB;
