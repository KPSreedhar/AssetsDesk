# Step 3.12.1 - Software Licence Register

## Scope

This step implements the software licence register using the existing `software_licenses` table and the existing `vendors` directory. It does not introduce new database tables or change the schema.

## Features

- List and search software licence records.
- Filter records by stored status.
- Create and edit software licence records.
- Link a record to an existing vendor (optional).
- Capture software name, licence type, purchased seat count, purchase date, expiry date, purchase cost, status and internal notes.
- Display allocated and available seat counts using active records in `software_allocations`.
- Show an expired indicator when an Active record has an expiry date earlier than the current date.
- Record create/update events in the existing activity log.
- Prevent reducing purchased seats below the number of currently active allocations.
- Enforce the existing `software.manage` permission and CSRF protection.

## Files

- `public/software.php`
- `public/software-form.php`
- `resources/views/layouts/header.php` (active navigation state)

## Database

No migration is required. The implementation uses the existing `software_licenses`, `software_allocations`, and `vendors` tables.

## Manual checks

1. Sign in with a role that has `software.manage`.
2. Open Software licenses from the sidebar.
3. Create a record with a software name and purchased seat count.
4. Confirm the record appears in the register.
5. Edit the record and confirm the changes persist.
6. Search by software name and filter by status.
7. Confirm vendor selection is optional and active vendors are selectable.
8. Confirm allocated/available seats display from active allocation rows.
9. If a record has more active allocations than the proposed new seat count, confirm the edit is rejected.
10. Confirm an Active record with a past expiry date is visibly marked Expired without silently changing its stored status.
11. Confirm create/update actions appear in Activity log.
12. Sign in without `software.manage` and confirm access is denied.
