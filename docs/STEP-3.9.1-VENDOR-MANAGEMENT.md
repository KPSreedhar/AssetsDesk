# Step 3.9.1 — Vendor Management

## Included
- Vendor directory with search across company, contact, email, phone and GSTIN.
- Create and edit vendor records.
- Company name, contact person, email, phone, GSTIN, address and internal notes.
- Active/inactive status. Inactive vendors remain linked to historical assets, purchase orders, maintenance and software licenses.
- Linked-record counts in the vendor directory.
- `procurement.manage` permission enforcement and before/after activity audit records.
- Vendor records are deactivated rather than deleted to preserve historical relationships.

## Database update (existing installation)
1. Back up the project folder and database.
2. Run `database/migrations/007_step3_9_1_vendor_management.sql` once in phpMyAdmin against the existing IT Asset Manager database.
3. Merge the ZIP into `C:\xampp\htdocs\IT-Asset-Manager-2.0`. Preserve `config/database.php` and your existing `vendor` folder.
4. Sign in with an account that has `procurement.manage`. Open **Vendors** from the left navigation.

For a brand-new installation, the updated `database/schema.sql` already includes these vendor columns; do not run the migration again.

## Test checklist
- [ ] Open Vendors and verify the directory loads.
- [ ] Add a vendor with company name and contact details.
- [ ] Try saving the same company name and verify duplicate validation.
- [ ] Enter an invalid email and verify validation.
- [ ] Enter a GSTIN with fewer or more than 15 characters and verify validation.
- [ ] Edit the vendor and verify changes persist.
- [ ] Deactivate a vendor and verify it appears under the Inactive filter.
- [ ] Verify existing asset/vendor links remain intact after deactivation.
- [ ] Verify create/update events appear in Activity Log.
