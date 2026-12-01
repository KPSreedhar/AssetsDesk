# Step 3.10.3 – Role & Permission Management

## Changes
- Added a Super Admin-only Role permissions page.
- Existing role-to-permission assignments can be viewed and updated.
- Super Admin is protected and always retains all permissions.
- Non-Super Admin roles cannot be granted `users.manage` or `roles.manage` through this screen.
- Permission updates are transactional and recorded in Activity Log.
- Existing `can()` checks query the database on each request, so updates apply on the next request without signing out.

## Installation
1. Back up the project.
2. Merge the extracted project files, preserving `config/database.php` and `vendor/`.
3. No database migration is required. This implementation uses the existing `roles`, `permissions`, `role_permissions`, and `activity_logs` tables.
4. Sign in as a Super Admin and open Governance → Role permissions.

## Notes
This screen edits the permission keys already present in the database. It does not invent CRUD-level permission keys for modules whose current application authorization is represented by a single permission such as `procurement.manage`.
