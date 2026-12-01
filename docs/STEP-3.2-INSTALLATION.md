# IT Asset Manager 2.0 — Step 3.2: Asset Register

## Included
- Searchable asset register with pagination (15 rows per page).
- Filters for status, category, location and active/deactivated state.
- Add asset and edit asset screens.
- Automatically generated unique asset tags (`ITAM-YYYY-XXXXXX`).
- Asset detail page with purchase, warranty, assignment, maintenance and recent activity information.
- Server-side permission checks: `assets.view` for reading and `assets.manage` for create/update.
- CSRF validation, prepared SQL statements, output escaping and audit records for create/update.

## Installation (XAMPP)
1. Export/backup `it_asset_manager_2_0` in phpMyAdmin.
2. Extract this ZIP and copy/merge its `IT-Asset-Manager-2.0` contents into `C:\xampp\htdocs\IT-Asset-Manager-2.0`.
3. Do not overwrite `config/database.php`; retain your working DB credentials.
4. No new database migration is required for Step 3.2. It uses the tables and lifecycle columns added in Step 3.1.
5. Open `http://localhost/IT-Asset-Manager-2.0/public/assets.php`.

## Test sequence
1. Sign in as Super Admin and open Hardware assets.
2. Click Add asset, enter a category and a few device details, then save.
3. Confirm the generated tag and open the asset details page.
4. Edit one field and save.
5. Confirm both create/update actions appear in the asset detail activity section and global Activity Log.
6. Test search by asset tag/serial/hostname and each filter.
7. Sign in as IT Auditor and verify Add/Edit controls are absent and direct access to `asset-form.php` returns Access denied.

## Important scope notes
- This step does not implement assignment/return, deactivation/reactivation, permanent deletion, QR/barcode rendering, Excel import/export or bulk actions. Those remain separate steps so each workflow can be tested safely.
- Asset status can be selected in the form at this stage. The later assignment and maintenance workflows will enforce state transitions and synchronize status automatically.
- The generated asset tag uses a random six-character suffix and is checked against existing tags before insert. The database UNIQUE constraint remains the final duplicate guard.
- Existing records are not migrated, deleted or overwritten by this step.
