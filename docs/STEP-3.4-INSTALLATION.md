# Step 3.4 — Employee Management

## Included
- Employee directory with search by employee ID, name, work email and Microsoft 365 account.
- Filters by employment status and department.
- Create, view and edit employee records.
- Employee identity, contact, department, location, employment type/status and joining/exit dates.
- Current and historical asset assignment display (read-only until the assignment workflow phase).
- Employee create/update audit entries.
- Separate `employees.view` and existing `employees.manage` permissions.

## Installation
1. Back up the project folder and export the `it_asset_manager_2_0` database.
2. Merge the ZIP's `IT-Asset-Manager-2.0` folder into `C:\xampp\htdocs\IT-Asset-Manager-2.0`.
3. Preserve your existing `config/database.php` and database. Do not import `database/schema.sql`.
4. In phpMyAdmin, select `it_asset_manager_2_0`, open SQL, and execute `database/migrations/005_step3_4_employee_management.sql`.
5. Sign in and open Employees from the sidebar.

## Permission behavior
- Super Admin and IT Admin retain employee management based on the existing `employees.manage` role mapping.
- All existing roles receive `employees.view` for read-only employee directory/detail access.
- Only users with `employees.manage` can create or edit records.

## Important scope boundary
This step does not yet perform onboarding/offboarding checklists or change asset assignments. Marking an employee as Exited is currently a record update only. The upcoming assignment/return workflow must enforce asset clearance before a complete offboarding process is introduced.

## Test checklist
- [ ] Employees menu appears for authenticated users with `employees.view`.
- [ ] Employee directory loads with zero employees and with existing records.
- [ ] Search works by employee ID, name, email and Microsoft 365 account.
- [ ] Department and status filters work together.
- [ ] IT Admin can create and edit an employee.
- [ ] Duplicate employee ID, email or Microsoft 365 account is rejected with a friendly message.
- [ ] Invalid email and exit date before joining date are rejected.
- [ ] Exited status requires an exit date.
- [ ] Employee details show previous/current assignment history if rows exist.
- [ ] Create/update actions appear in Activity Log.
- [ ] IT Auditor can view but cannot create or edit employee records.
