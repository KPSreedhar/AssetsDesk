# Step 3.13.7, 3.13.9 and 3.13.10 checks

1. Import `database/migrations/013_step3_13_7_9_10_financial_exports_saved_reports.sql` once.
2. Open Reports > Financial reports; compare purchase cost totals against the asset register.
3. Check straight-line depreciation for an asset with a purchase date, salvage value and category useful life. Categories with depreciation method `None` must show zero depreciation.
4. Apply date/category/location/status filters and confirm the table and CSV contain the same assets.
5. Open Export management and test each CSV link. Open CSV files in Excel and verify headers and values.
6. From each report page, save the current filters; open Saved reports, reopen the saved report and confirm the filters are restored.
7. Delete a saved report and confirm it disappears. Confirm one user's saved reports are not visible to another user.
8. Verify no Audit Reports card or route was added. Existing Activity Log remains unchanged and available only through its existing permission.

Financial depreciation is an operational straight-line estimate only. It is not a statutory accounting or tax depreciation statement.
