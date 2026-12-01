-- Step 3.3.1: lifecycle action permissions.
-- Step 3.1 already added is_active, deactivated_at, deactivated_by and deactivation_reason.
-- This migration is safe to re-run.
INSERT IGNORE INTO permissions (permission_key, description)
VALUES ('assets.deactivate', 'Deactivate and reactivate assets while preserving history');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.permission_key='assets.deactivate'
WHERE r.name IN ('IT Admin','Super Admin');

-- Enforce Super Admin-only deletion even if an earlier permission seed was too broad.
DELETE rp FROM role_permissions rp
JOIN roles r ON r.id=rp.role_id
JOIN permissions p ON p.id=rp.permission_id
WHERE r.name <> 'Super Admin' AND p.permission_key='assets.delete';
