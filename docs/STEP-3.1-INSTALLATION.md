# Step 3.1 — Asset database foundation

## What this step changes

This step adds an explicit active/deactivated lifecycle to the existing `assets` table. It deliberately keeps the existing asset `status` column separate:

- `status` describes the operational condition/state (`InStock`, `Assigned`, `UnderMaintenance`, `Damaged`, `Retired`, `Lost`).
- `is_active` controls whether the asset record is active in the application.
- `deactivated_at`, `deactivated_by`, and `deactivation_reason` retain the latest deactivation details.
- `activity_logs` remains the long-term event history. Each deactivate/reactivate action must write an audit event with the actor, timestamp, reason and before/after values.

The existing schema already contains `asset_tag` and `qr_payload` as unique fields. The asset tag can also be encoded as a barcode value; a separate barcode column is not required at this stage. `asset_assignments` and `asset_maintenance` already preserve assignment and repair history.

## Before running the migration

1. Keep Apache and MySQL running.
2. Open phpMyAdmin and select **`it_asset_manager_2_0`**.
3. Choose **Export → Quick → SQL → Go** to create a backup.
4. Open the **Import** tab and import `database/migrations/003_step3_1_asset_lifecycle.sql` from this package.
5. Confirm phpMyAdmin reports successful execution.

**Run this migration only once.** It uses `ALTER TABLE` and is not intended to be imported a second time. It does not drop tables or delete existing records.

## Verify in phpMyAdmin

Select `it_asset_manager_2_0` → `assets` → **Structure**. Confirm these columns exist:

- `is_active` (TINYINT, default 1)
- `deactivated_at` (DATETIME, NULL)
- `deactivated_by` (BIGINT, NULL)
- `deactivation_reason` (VARCHAR(500), NULL)

Existing assets will automatically have `is_active = 1`.

You can also run this read-only verification query:

```sql
SELECT
    COUNT(*) AS total_assets,
    SUM(is_active = 1) AS active_records,
    SUM(is_active = 0) AS deactivated_records
FROM assets;
```

## Permission rules after migration

| Role | View | Create/update | Deactivate/reactivate | Delete |
|---|---:|---:|---:|---:|
| Super Admin | Yes | Yes | Yes | Yes |
| IT Admin | Yes | Yes | Yes | No |
| IT Auditor | Yes | No | No | No |

The application must still check permissions server-side on every action. Hiding a button is not a security control.

## Relationship overview

See `database/diagrams/asset-management-erd.png` for the asset-centred relationship diagram. The full database overview remains in `database/diagrams/itam-erd.png` and `docs/DATABASE.md`.

## Next step

Step 3.2 will implement the actual asset listing, search, filters and pagination. This database step is the foundation only; it does not yet implement asset create/edit/deactivate screens.
