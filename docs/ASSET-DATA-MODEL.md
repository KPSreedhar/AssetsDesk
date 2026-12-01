# Asset data model — quick reference

## Main `assets` record

| Field | Purpose |
|---|---|
| `id` | Internal numeric primary key |
| `asset_tag` | Human-readable unique asset identifier |
| `qr_payload` | Unique payload stored in a QR code |
| `category_id` | Required link to `asset_categories` |
| `purchase_order_item_id` | Optional link to the procurement line item |
| `vendor_id` / `location_id` | Optional supplier and office/site links |
| `manufacturer`, `model`, `serial_number`, `hostname` | Device identity and inventory details |
| `status` | Operational state: InStock, Assigned, UnderMaintenance, Damaged, Retired or Lost |
| `condition_status` | Physical condition: New, Good, Fair or Poor |
| `purchase_date`, `purchase_cost`, `salvage_value`, `useful_life_months` | Depreciation inputs |
| `warranty_start`, `warranty_end` | Warranty period |
| `is_active` | Application-level active/deactivated flag added in Step 3.1 |
| `deactivated_at`, `deactivated_by`, `deactivation_reason` | Latest deactivation details added in Step 3.1 |
| `created_by`, `created_at`, `updated_at` | Record ownership and timestamps |

## Key relationships

- `asset_categories` 1 → many `assets`.
- `locations` 1 → many `assets`.
- `vendors` 1 → many `assets`.
- `purchase_order_items` 1 → many `assets` (optional relationship).
- `assets` 1 → many `asset_assignments` (assignment/return history).
- `assets` 1 → many `asset_maintenance` (repair history).
- `users` 1 → many `activity_logs`; a log row may reference an asset using `entity_type = 'asset'` and `entity_id = assets.id`.
- `users` 1 → many deactivated assets through `assets.deactivated_by`.

## Lifecycle design

Do not use `status = 'Retired'` as a substitute for deactivation. Retirement is an operational lifecycle state; deactivation hides/locks a record in the application while preserving it. The application should exclude `is_active = 0` from normal inventory views unless the user selects an inactive-record filter.

Do not physically delete an asset with assignment, maintenance, procurement or audit history. Prefer deactivation or `Retired`. Only Super Admin receives the delete permission, and deletion workflows must check dependencies and preserve audit evidence.
