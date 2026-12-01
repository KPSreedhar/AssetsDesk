# Step 3.13.4–3.13.6 Report Checks

No database migration is required. These pages read existing procurement, maintenance and software licence records.

## Procurement reports
- Open `public/procurement-reports.php` from the Reports dashboard.
- Check PO count, status, vendor, order-date range and search filters.
- Verify each PO total against its Purchase Order view, including currency.
- Verify receipt count, received quantity and last-received date against Goods Receipt history.
- Export CSV and confirm it reflects the same filters.
- Confirm multi-currency PO values remain grouped by currency in the report; vendor activity values are not currency-converted.

## Maintenance reports
- Open `public/maintenance-reports.php`.
- Check reported-date range, vendor, status and search filters.
- Verify repair cost, warranty claim, sent/received dates, issue and resolution against Maintenance records.
- Check vendor job counts, completed jobs, costs and average turnaround days.
- Export CSV and confirm it reflects the same filters.

## Software licence reports
- Open `public/software-license-reports.php`.
- Check vendor, record status, expiry window and search filters.
- Verify purchased seats, active allocations and available seats against each Software Licence detail page.
- Verify renewal counts and renewal costs against renewal history.
- Export CSV and confirm it reflects the same filters.
- Confirm licence keys and encrypted key data never appear in the page or export.

## Cross-module checks
- Confirm users without `reports.view` cannot open these pages or exports.
- Confirm the Reports dashboard links to all three new reports.
- Confirm existing dashboard, asset reports and employee/assignment reports still work.
- Confirm empty datasets display a useful empty state rather than an error.
