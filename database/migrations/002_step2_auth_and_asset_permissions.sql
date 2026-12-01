-- Step 2 migration for it_asset_manager_2_0.
-- Take a database backup before running. Safe to run more than once.

CREATE TABLE IF NOT EXISTS login_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 identity_value VARCHAR(190) NOT NULL,
 ip_address VARCHAR(45) NOT NULL,
 was_successful TINYINT(1) NOT NULL DEFAULT 0,
 attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_login_attempt_identity_ip_time(identity_value,ip_address,attempted_at),
 INDEX idx_login_attempt_time(attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT IGNORE INTO permissions(permission_key,description)
VALUES ('assets.deactivate','Deactivate assets while preserving their records and history');

-- IT Admin may deactivate assets, but must not delete them.
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='assets.deactivate'
WHERE r.name IN ('IT Admin','Super Admin');

-- Make the delete permission description unambiguous. Existing grants are not changed.
UPDATE permissions SET description='Delete asset records (Super Admin only)' WHERE permission_key='assets.delete';
