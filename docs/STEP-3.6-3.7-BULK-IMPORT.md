# Steps 3.6 and 3.7 — Bulk Asset & Employee Import

## What is included
- Excel `.xlsx` (first worksheet) and `.csv` import.
- Downloadable CSV templates that open in Microsoft Excel.
- Preview and validation before database changes.
- Up to 5,000 data rows and 10 MB per upload.
- Row-level error display with original spreadsheet row number.
- Existing records and duplicates are rejected, never silently overwritten.
- Import valid rows only; invalid rows are skipped.
- Asset category, vendor, location and employee department names are matched by name and created if missing.
- Imported assets are always created as Active `InStock` and are not assigned to employees.
- Employee ID, email and Microsoft 365 account duplicate checks.
- Individual audit entries plus import batch summary in `import_batches`.

## Install
1. Back up the project and database.
2. Merge this ZIP into `C:\xampp\htdocs\IT-Asset-Manager-2.0`.
3. Preserve `config/database.php` and `vendor`.
4. No database migration is required. Uses existing `import_batches` table.
5. Sign in with an account that has `assets.manage` for asset imports or `employees.manage` for employee imports.
6. Open Assets or Employees and choose **Import Excel**.

## Excel columns
Asset template: `asset_tag, category, serial_number, manufacturer, model, hostname, vendor, location, purchase_date, purchase_cost, salvage_value, useful_life_months, warranty_start, warranty_end, invoice_number, invoice_date, po_number, condition, notes`.

Employee template: `employee_id, full_name, email, microsoft_365_account, department, location, employment_type, employment_status, joining_date, exit_date, phone, notes`.

Dates may be `YYYY-MM-DD`, `DD/MM/YYYY`, `DD-MM-YYYY`, or Excel date cells. Employment type values: `FullTime`, `PartTime`, `Intern`, `Contract`. Employment status: `Preboarding`, `Active`, `NoticePeriod`, `Exited`. Condition: `New`, `Good`, `Fair`, `Poor`.

## Import behavior
- Required fields: asset tag and category for assets; employee ID and full name for employees.
- Asset tag and serial number duplicates are rejected. Employee ID, email and Microsoft 365 account duplicates are rejected.
- Category, vendor, location and department values are matched case-insensitively only through exact DB name lookup as currently implemented; a missing name is created as a new lookup record.
- Import never updates existing records and does not create assignment rows.
- Valid rows are inserted in a single database transaction. A database-level failure rolls back the import.
- Row validation failures are shown before confirmation and excluded from insertion.
