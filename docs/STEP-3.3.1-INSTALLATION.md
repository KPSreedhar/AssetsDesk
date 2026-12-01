# Step 3.3.1 — Asset lifecycle actions

## Included
- IT Admin and Super Admin can deactivate and reactivate assets.
- A reason is required for deactivation.
- Currently assigned assets cannot be deactivated until returned.
- Super Admin alone can request permanent deletion.
- Deletion is blocked when assignment, maintenance, or asset-specific activity history exists. This protects audit history.
- Lifecycle actions are written to `activity_logs` with actor, timestamp, before/after values, IP and user agent.

## Install
1. Back up the project folder and export `it_asset_manager_2_0` in phpMyAdmin.
2. Extract the ZIP and merge its `IT-Asset-Manager-2.0` folder into `C:\xampp\htdocs\IT-Asset-Manager-2.0`.
3. Keep your existing `config/database.php` and database credentials.
4. In phpMyAdmin, select `it_asset_manager_2_0` and import `database/migrations/004_step3_3_1_asset_lifecycle_actions.sql`.
5. Open an asset details page (`public/asset-view.php?id=...`). Lifecycle actions appear near the bottom for permitted roles.

## Important notes
- Do not re-run the Step 3.1 migration. Its lifecycle columns are already present.
- This step does not add QR/barcode functionality yet. That is a separate sub-step.
- Permanent deletion is intentionally conservative. If any assignment, maintenance or asset activity history exists, the record must remain deactivated instead of being physically deleted.
- Run this on localhost first. Keep the database backup until all role tests pass.
