# Database guide

Database used by this installation: `it_asset_manager_2_0` (MySQL 8.0.16+, InnoDB, utf8mb4). IDs are unsigned `BIGINT` auto-increment keys unless a composite key is more appropriate. All timestamps are stored by MySQL; application timezone defaults to `Asia/Kolkata`.

## Identity and access
- **roles**: named access profiles (Super Admin, IT Admin, IT Auditor).
- **permissions**: individual capabilities, e.g. `assets.manage`.
- **role_permissions**: many-to-many role/capability mapping.
- **users**: administrator login accounts, password hashes, active flag and last login.

## Organization
- **departments**: normalized department master.
- **locations**: office/site master.
- **employees**: employee code, identity, department, location, employment lifecycle and dates. Employee records are retained for history; mark exited rather than deleting historical people.
- **vendors**: suppliers and repair partners.

## Inventory and procurement
- **asset_categories**: categories and default useful life for depreciation.
- **purchase_orders**: supplier order header, currency, tax, totals and lifecycle.
- **purchase_order_items**: ordered category/description, quantity, price and received quantity.
- **assets**: one row per physical item; asset tag and QR payload are unique. Purchase cost, salvage value and useful life support straight-line depreciation. Warranty is a date range. Step 3.1 adds `is_active` plus latest deactivation metadata, separate from the operational `status`.
- **asset_assignments**: immutable allocation episodes. `returned_at IS NULL` means currently assigned. Generated column `active_asset_id` plus unique index prevents two open assignments for one asset, including concurrent requests when writes are correctly transactional.
- **asset_maintenance**: repair events, vendors, dates, issue, status, cost and resolution.

## Software
- **software_licenses**: product/license pool, vendor, seat count, expiry and cost. `license_key_encrypted` is reserved for application-layer authenticated encryption; never store plaintext secrets here.
- **software_allocations**: seat assignment/revocation history per employee.

## Audit, alerts and imports
- **activity_logs**: actor, event, entity, summary, before/after JSON, changed-field list, IP, user agent and timestamp. User deletion sets actor to NULL instead of deleting evidence. Do not cascade-delete logs.
- **notifications**: in-app notifications with optional user, target entity, schedule and read timestamp.
- **import_batches**: import summary, filename, row counts and JSON row-level result detail.

## Main relationship map
- roles 1-to-many users; roles many-to-many permissions through role_permissions.
- departments/locations 1-to-many employees; locations 1-to-many assets.
- vendors 1-to-many purchase_orders, assets, maintenance jobs and software licenses.
- purchase_orders 1-to-many purchase_order_items; purchase_order_items 1-to-many assets (optional link).
- asset_categories 1-to-many assets and purchase_order_items.
- assets 1-to-many assignment history and maintenance history.
- employees 1-to-many hardware assignments and software allocations.
- software_licenses 1-to-many software allocations.
- users 1-to-many activity_logs, notifications and created records.

## Important design rules
1. Never overwrite an old assignment to represent a new one. Close it with `returned_at`, then insert a new row.
2. Assignment and return must update the asset status and insert the activity log inside the same transaction.
3. Employee offboarding should be blocked until open hardware/software allocations are cleared or a documented exception is approved.
4. Do not physically delete assets or employees that have history. Use `Retired` / `Exited` lifecycle states.
5. `purchase_cost`, `salvage_value`, `useful_life_months` are the inputs to straight-line depreciation. The app helper calculates current book value; scheduled snapshots can be added for financial period reporting.
6. Audit JSON must exclude password hashes, license keys, MFA secrets and other credentials.
