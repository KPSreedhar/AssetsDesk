-- Step 3.4: Employee Management permissions. Safe to run more than once.
INSERT INTO permissions(permission_key,description) VALUES
('employees.view','View employee records')
ON DUPLICATE KEY UPDATE description=VALUES(description);
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='employees.view';
-- Existing employees.manage permission remains assigned according to existing role setup.
