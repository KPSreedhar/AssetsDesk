# Step 3.5.1 — Individual Asset Assignment & Return

## Included
- Assign one available asset to one Active employee.
- Employee identity is displayed and recorded using Employee ID, full name and work email. Identical employee names remain distinguishable.
- Asset identity is displayed and recorded using asset tag and serial number. When the asset has a serial number on record, the physical serial number must be confirmed before assignment.
- Handover date/time, condition, remarks and processing IT administrator are recorded.
- Return date/time, condition, remarks and processing IT administrator are recorded.
- Asset status automatically changes from `InStock` to `Assigned`, then back to `InStock` on return.
- A deactivated asset or an asset not in `InStock` cannot be assigned.
- Row-level transactions and locks protect assignment/return operations. The database's existing one-open-assignment unique key remains the final duplicate-assignment safeguard.
- Each assignment is retained as a separate history row. Asset and employee details pages show the complete transaction history.
- Assignment and return actions create audit log entries.

## Installation
1. Back up the project folder and export the `it_asset_manager_2_0` database in phpMyAdmin.
2. Extract/merge the ZIP's `IT-Asset-Manager-2.0` folder into `C:\xampp\htdocs\IT-Asset-Manager-2.0`.
3. Preserve your existing `config/database.php`, `vendor` folder and database. Do not import `database/schema.sql`.
4. In phpMyAdmin, select `it_asset_manager_2_0`, open SQL, and execute `database/migrations/006_step3_5_1_asset_assignment_return.sql` once.
5. Sign in as Super Admin or IT Admin and open **Assignments** in the sidebar.

## Important behavior
- Only Active employees appear in the assignment form.
- Only active assets with status `InStock` and no open assignment are available.
- If an asset has a serial number recorded, that exact serial must be entered for confirmation. If no serial number is stored, the confirmation field is optional.
- Returning an asset updates its condition and status, but does not delete or overwrite the assignment record.
- Existing asset deactivation protection remains in place: an asset with status `Assigned` or an open assignment cannot be deactivated.
- This step does not yet implement bulk assignment, onboarding/offboarding clearance, or maintenance workflows.

## Manual test checklist
- [ ] Assign an In Stock asset to an Active employee.
- [ ] Confirm Employee ID, name and email are shown correctly.
- [ ] Try assigning an asset with a wrong serial number; assignment must be rejected.
- [ ] Confirm a correct serial number allows assignment.
- [ ] Confirm asset status changes to Assigned and appears under Current assignments.
- [ ] Confirm a second open assignment for the same asset is rejected.
- [ ] Confirm inactive, Under Maintenance, Damaged, Retired and Lost assets are not assignable.
- [ ] Try assigning to Preboarding, NoticePeriod or Exited employee; assignment must be rejected.
- [ ] Return the asset with date/time, condition and remarks.
- [ ] Confirm asset status returns to In Stock and the assignment moves to History.
- [ ] Confirm assignment and return details appear on both asset and employee detail pages.
- [ ] Confirm Activity Log contains assignment and return events with the acting administrator.
- [ ] Confirm an assigned asset cannot be deactivated.
- [ ] Confirm IT Auditor cannot open assignment management.
