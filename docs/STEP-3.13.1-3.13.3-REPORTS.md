# Step 3.13.1–3.13.3: Reports Dashboard, Asset Reports, Employee & Assignment Reports

## Included
- `public/reports.php`: live reporting dashboard with asset, employee and assignment KPIs plus status/category breakdowns.
- `public/asset-reports.php`: filterable inventory report with status, category and location summaries.
- `public/employee-assignment-reports.php`: employee-wise current asset overview, unassigned employee view and assignment/return history.
- `public/report-export.php`: CSV exports for filtered asset inventory, employee overview and assignment history.

## Access control
All report pages and exports require the existing `reports.view` permission. No database migration is required.

## Data and security notes
- Reports read from existing operational tables and do not create or modify business records.
- Software licence keys and encrypted secrets are not selected or exported.
- CSV output includes a UTF-8 BOM for spreadsheet compatibility and prefixes potentially executable spreadsheet cells to reduce CSV formula injection risk.
- Assignment history screen shows the latest 500 matching transactions for responsiveness; its CSV export includes all matching transactions.

## Installation
1. Back up the project folder.
2. Extract this release over the existing project, preserving `config/database.php`, `.env` values and the existing database.
3. No SQL migration is needed.
4. Sign in with a role that has `reports.view` and open Reports from the sidebar.

## Test checklist
- Open Reports dashboard and verify totals against the relevant module registers.
- Open Asset Reports; test search, status, category, location and record-state filters.
- Export filtered asset results and verify the CSV matches the screen filters.
- Open Employee & Assignment Reports; test employee search, department, employment status, assigned/unassigned/returned filters and date range.
- Export employee overview and assignment history; verify employee IDs, asset tags, assigned/returned dates and conditions.
- Test a user without `reports.view`; all report pages and CSV export should return access denied.
