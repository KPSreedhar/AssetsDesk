# Step 3.11.1 – Maintenance Management

## Included
- Maintenance register with search and status filters.
- Create maintenance requests against existing active assets.
- Asset lookup includes asset tag, model, serial number and current status.
- Link a repair request to an existing vendor, or leave it as internal IT / unassigned.
- Update vendor assignment, status, sent/received dates, repair cost, warranty claim and resolution.
- Maintenance requests are linked to the original asset using `asset_id`.
- Asset detail page shows the latest five maintenance records and links to each request.
- Direct creation from an asset profile preselects that asset.
- Prevents more than one open maintenance request per asset.
- Creates activity-log records for request creation and updates.
- When a request is created, the asset status becomes `UnderMaintenance`.
- When the last open request is completed/cancelled, asset status returns to `Assigned` if an open employee assignment exists, otherwise `InStock`.
- Assignment history is not modified or deleted.

## Installation
1. Back up the project folder and database.
2. Extract this ZIP and merge the project files into the existing project.
3. Preserve `config/database.php` and `vendor/`.
4. Run `database/migrations/011_step3_11_1_maintenance_management.sql` once in phpMyAdmin.
5. Sign in with an account that has `maintenance.manage` permission and open Operations → Maintenance.

## Database notes
The original `database/schema.sql` already defines `asset_maintenance`. Migration 011 uses `CREATE TABLE IF NOT EXISTS` for installations where the table is absent, and ensures the maintenance permission exists. Existing vendor and asset records are referenced; no duplicate vendor or asset tables are created.

## Statuses
- Reported
- SentToVendor
- InProgress
- WaitingForParts
- Completed
- Cancelled

New requests start as Reported. Completing a repair requires a received-back date.
