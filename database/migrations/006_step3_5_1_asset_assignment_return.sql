-- Step 3.5.1: Individual asset assignment and return
-- Run once against it_asset_manager_2_0 after taking a database backup.
-- Snapshot columns preserve the exact identities used at transaction time.

ALTER TABLE asset_assignments
    ADD COLUMN employee_code_snapshot VARCHAR(60) NULL AFTER employee_id,
    ADD COLUMN employee_name_snapshot VARCHAR(150) NULL AFTER employee_code_snapshot,
    ADD COLUMN employee_email_snapshot VARCHAR(190) NULL AFTER employee_name_snapshot,
    ADD COLUMN asset_tag_snapshot VARCHAR(80) NULL AFTER asset_id,
    ADD COLUMN serial_number_snapshot VARCHAR(150) NULL AFTER asset_tag_snapshot;

-- Keep assignment management permission explicit and available to Super Admin / IT Admin.
INSERT IGNORE INTO permissions(permission_key, description)
VALUES ('assignments.manage', 'Assign assets to employees and process asset returns');

INSERT IGNORE INTO role_permissions(role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.permission_key = 'assignments.manage'
WHERE r.name IN ('Super Admin', 'IT Admin');
