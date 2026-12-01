# Step 3.10.2 – User Management

## Included
- User directory with search by full name, username, and email.
- Filters for account status and existing roles.
- Create user accounts with an initial password (minimum 12 characters).
- Update name, username, email, and assigned existing role.
- Activate/deactivate accounts without deleting historical records.
- Administrator-initiated password reset (minimum 12 characters).
- Audit events for user creation, updates, activation/deactivation, and password resets.
- Prevent self-deactivation and self-role changes.
- Prevent deactivation or demotion of the last active Super Admin.
- Revalidate the signed-in user's active status and role from the database on each request so account and role changes take effect promptly.

## Database
No database migration is required. The feature uses the existing `users`, `roles`, `permissions`, `role_permissions`, and `activity_logs` tables.

The existing `users.manage` permission controls access. In the supplied schema this permission is granted to Super Admin only. IT Admin and IT Auditor do not receive user-management access by default.

## Installation
1. Back up the project files and database.
2. Extract this ZIP and merge the project folder into the existing installation.
3. Preserve `config/database.php` and the existing `vendor` directory.
4. No SQL migration is needed.
5. Sign in as a Super Admin and open Governance → Users & roles.

## Operational notes
- User accounts are deactivated, not deleted, so activity history remains attributable.
- Password reset does not send email. Communicate the new password to the user using an approved secure channel.
- Role creation and fine-grained permission editing are not part of this step; they are planned for Step 3.10.3.
