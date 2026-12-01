# Step 3.5.2 — Bulk Assignment & Return

## Features
- Bulk-assign up to 100 available assets to one Active employee.
- Each selected asset with a serial number on record requires its own serial confirmation.
- Bulk-return up to 100 currently assigned assets.
- Captures common transaction date/time, condition and remarks for the selected batch.
- Creates individual asset/assignment audit events plus a batch summary event.
- Updates each asset status using the same lifecycle rules as individual assignment/return.
- All-or-nothing processing: one invalid item rolls back the entire batch.
- Existing individual assignment and return routes remain unchanged.

## Install
1. Back up the project and database.
2. Merge the project folder into `C:\xampp\htdocs\IT-Asset-Manager-2.0`.
3. Preserve `config/database.php`.
4. No database migration is required for this step. It uses the Step 3.5.1 schema.
5. Sign in as an authorized Super Admin or IT Admin.
6. Open Assignments, then choose **Bulk operations**, or visit `bulk-assignments.php`.

## Test checklist
- [ ] Bulk-assign 2 or more In Stock assets to an Active employee.
- [ ] Confirm the correct serial number for every selected asset with a recorded serial.
- [ ] Submit one incorrect serial among multiple assets; verify no asset is assigned.
- [ ] Confirm all successfully selected assets change to Assigned.
- [ ] Confirm a duplicate/open, deactivated or non-In-Stock asset cannot be processed.
- [ ] Bulk-return 2 or more open assignments.
- [ ] Try a return date earlier than one selected assignment; verify the whole batch rolls back.
- [ ] Confirm all returned assets transition to In Stock, unless already deactivated.
- [ ] Confirm individual transaction history and audit events exist for every item.
- [ ] Confirm batch-level audit event exists.
- [ ] Confirm individual assignment and return still work.
- [ ] Confirm unauthorized roles cannot access the page or action endpoint.
