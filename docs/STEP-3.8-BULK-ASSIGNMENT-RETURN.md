# Step 3.8 — Multi-employee Bulk Assignment & Return

## Included
- Create up to 100 employee/asset assignment pairs in one submission.
- Employee lookup accepts **Employee ID OR email** (one identifier per row).
- Asset lookup accepts **Asset Tag OR serial number** (one identifier per row).
- Add/remove assignment rows in the browser; datalist suggestions are provided for active employees and available assets.
- Bulk return supports filtering current assignments by Asset Tag, serial number, Employee ID, email, or employee name, then selecting multiple rows.
- Individual assignment history and audit events are recorded for every pair, plus a batch-level event.
- All-or-nothing transaction: if any row is invalid, no row in the batch is saved.
- Prevents duplicate assets within a batch, duplicate/ambiguous identifier matches, inactive employees, inactive assets, non-stock assets, and assets with an open assignment.
- Existing one-employee/multiple-asset POST workflow remains accepted for backward compatibility.

## Identifier rules
- Employee identifier is matched exactly, case-insensitively, against `employees.employee_code` OR `employees.email`.
- Asset identifier is matched exactly, case-insensitively, against `assets.asset_tag` OR `assets.serial_number`.
- If an identifier matches zero or multiple records, the batch is rejected with a row-specific error. Use Asset Tag if a serial number is not unique.
- A single asset may appear only once in a batch. An employee may appear on multiple rows to receive multiple assets.

## Install
1. Back up the project folder and database.
2. Merge this ZIP into `C:\xampp\htdocs\IT-Asset-Manager-2.0`.
3. Preserve `config/database.php` and your existing `vendor` folder if prompted.
4. No database migration is required; this uses the existing Step 3.5.1 assignment schema.
5. Sign in as a user with `assignments.manage` and open Assignments → Bulk operations.

## Test checklist
- [ ] Assign one asset using Employee ID + Asset Tag.
- [ ] Assign another using email + serial number.
- [ ] Assign multiple different employees/assets in one batch.
- [ ] Reuse one employee across multiple rows.
- [ ] Duplicate an asset row and verify the entire batch is rejected.
- [ ] Enter an unknown employee or asset identifier and verify no rows are saved.
- [ ] Use a non-unique serial number and verify the batch asks for Asset Tag.
- [ ] Verify assignment snapshots and activity log entries for each successful pair.
- [ ] Filter bulk returns using Asset Tag, serial number, Employee ID and email.
- [ ] Return multiple assets and verify each assignment's history and audit entry.
