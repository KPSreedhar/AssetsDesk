# Implementation roadmap

## Phase 1: Foundation (included in this delivery)
- [x] Independent project structure
- [x] MySQL schema with foreign keys, indexes and transaction-friendly InnoDB tables
- [x] Roles and permission mapping
- [x] Secure password hashing, session regeneration and CSRF foundation
- [x] Dashboard metrics and warranty watch
- [x] Activity log schema and audit helper
- [x] Straight-line depreciation calculation helper
- [x] Database ERD and documentation

## Phase 2: Core inventory workflows
- [ ] Asset list/search/filter and asset create/edit/detail/archive
- [ ] Assignment/return workflow with transaction + row lock and one-open-assignment constraint
- [ ] Employee CRUD, onboarding/offboarding checklist and asset clearance
- [ ] Asset QR generation, printable labels and camera scan flow
- [ ] Bulk CSV import with preview, row-level errors, rollback/partial-success policy

## Phase 3: Operations
- [ ] Vendors and purchase orders with line items and receiving
- [ ] Maintenance tickets, vendor repair, cost and asset status transitions
- [ ] Software license inventory, seat allocation and expiry
- [ ] Warranty notification rules (30/60/90 days), in-app notification center and scheduled CLI task
- [ ] Depreciation report with configurable useful life/salvage value and month-end snapshot option

## Phase 4: Governance and reporting
- [ ] Complete permission enforcement on every route and action
- [ ] Global and per-asset/per-employee audit timeline with before/after diff
- [ ] Reports, saved filters, CSV/XLSX export (PhpSpreadsheet)
- [ ] User/role administration and auditor read-only screens
- [ ] Backup/restore, retention policy, logging and deployment hardening

## Acceptance tests before production
- Concurrent assignment attempts cannot assign one asset to two employees.
- Every create/update/return/retire/import action records actor, timestamp, entity, changed fields and before/after values.
- Passwords, license secrets and sensitive tokens never appear in audit JSON or logs.
- Warranty alerts do not duplicate on every page load.
- Depreciation never falls below salvage value and stops at the configured useful life.
- Employee offboarding cannot complete while assets or software allocations remain open unless an authorized exception is recorded.
- All input is validated server-side; all SQL is parameterized; output is escaped.


## Step 2 update (authentication and UI foundation)
- [x] Username/email sign-in with failed-attempt throttling
- [x] 30-minute idle session timeout
- [x] Light/dark theme preference
- [x] IT Admin asset deactivation permission separated from deletion
- [ ] Asset module endpoints must enforce `assets.deactivate` and `assets.delete` independently


## Step 2 update (authentication and UI foundation)
- [x] Username/email sign-in with failed-attempt throttling
- [x] 30-minute idle session timeout
- [x] Light/dark theme preference
- [x] IT Admin asset deactivation permission separated from deletion
- [ ] Asset module endpoints must enforce `assets.deactivate` and `assets.delete` independently


## Step 3.4 delivery
- [x] Employee directory, search and filters
- [x] Employee create, view and edit
- [x] Department and location mapping
- [x] Employment type/status and joining/exit dates
- [x] Employee asset assignment history (read-only)
- [x] Employee activity audit
- [ ] Onboarding/offboarding checklist and asset clearance (future assignment workflow)


## Step 3.5.1 delivery
- [x] Individual asset assignment to Active employees
- [x] Employee ID/name/email identity snapshots
- [x] Asset tag/serial number identity snapshots and serial confirmation
- [x] Handover date, processor, condition and remarks
- [x] Return date, processor, condition and remarks
- [x] Automatic asset status transitions
- [x] Transaction-safe assignment/return and complete history
- [x] Assignment and return audit events
- [ ] Bulk assignment/return (separate future step)


## Step 3.5.2 delivery
- [x] Bulk assignment of multiple available assets to one Active employee
- [x] Per-asset serial number confirmation for assets with a recorded serial
- [x] Bulk return of multiple currently assigned assets
- [x] All-or-nothing transaction behavior (any failed item rolls back the batch)
- [x] Per-asset audit records and batch-level audit event
- [x] Limit batch size to 100 items per operation


## Steps 3.6 and 3.7 delivery
- [x] Asset Excel/CSV import with preview and row validation
- [x] Employee Excel/CSV import with preview and row validation
- [x] Duplicate detection and no silent overwrite
- [x] Lookup creation for categories, vendors, locations and departments
- [x] Import batch and per-record audit events
- [x] Imported assets default to In Stock and remain unassigned

## Step 3.8 delivery
- [x] Multi-employee / multi-asset assignment rows (one employee-asset pair per row)
- [x] Employee lookup by Employee ID OR email
- [x] Asset lookup by Asset Tag OR serial number
- [x] Bulk return filtering by asset or employee identifiers
- [x] Exact-match validation, ambiguity handling and duplicate asset prevention
- [x] All-or-nothing batch processing and individual + batch audit events


## Step 3.9.1 delivery
- [x] Vendor directory with search and active/inactive filters
- [x] Create and edit vendor records
- [x] Company name, contact, email, phone, GSTIN, address and internal notes
- [x] Active/inactive vendor status without deleting historical references
- [x] Linked-record counts for assets, purchase orders, maintenance and licenses
- [x] Permission enforcement and before/after activity audit
- [ ] Purchase order management (Step 3.9.2)


## Step 3.9.3: Goods Receiving Management
- [x] Goods receipt records and delivery/invoice metadata
- [x] Partial and complete goods receiving
- [x] Optional asset registration with serial-number validation and automatic asset tags
- [x] Receipt history and links to generated assets
- [x] Close outstanding quantities after partial receipt with mandatory reason


## Step 3.10.1 delivery
- [x] Confirmed existing Activity Log page and `activity.view` permission remain present
- [x] Confirmed Governance navigation group already exists in shared sidebar
- [x] Added independent vertical scrolling to sidebar so lower navigation links remain reachable on shorter screens
- [x] Preserved existing dashboard View all link and Activity Log implementation
- [ ] User Management (Step 3.10.2)


## Step 3.11.1 delivery
- [x] Maintenance register with search and status filtering
- [x] Create maintenance requests against existing assets
- [x] Assign existing vendors or leave requests for internal IT
- [x] Track request status, sent/received dates, repair cost, warranty claim and resolution
- [x] Link maintenance requests to original asset records
- [x] Show maintenance history and direct request links on asset detail
- [x] Prevent duplicate open maintenance requests per asset
- [x] Preserve assignment history and restore asset status after completion/cancellation
- [x] Audit maintenance request creation and updates

## Step 3.12 Software Licence Management
- 3.12.1 Software Licence Register: delivered.
- 3.12.2 Licence Details & Secure Key Storage: delivered in combined Step 3.12.2–3.12.6.
- 3.12.3 Employee Licence Allocation: delivered in combined Step 3.12.2–3.12.6.
- 3.12.4 Licence Release & Allocation History: delivered in combined Step 3.12.2–3.12.6.
- 3.12.5 Expiry & Renewal Tracking: delivered in combined Step 3.12.2–3.12.6.
- 3.12.6 Licence Dashboard & Summary: delivered in combined Step 3.12.2–3.12.6.

## Step 3.13 Reports & Analytics
- [x] 3.13.1 Reports Dashboard — overview, summary cards and asset status/category analytics.
- [x] 3.13.2 Asset Reports — complete inventory, asset status, category and location reports with filters and CSV export.
- [x] 3.13.3 Employee & Assignment Reports — employee-wise asset overview, unassigned employees, assignment/return history and CSV export.
- [ ] 3.13.4 Procurement Reports
- [ ] 3.13.5 Maintenance Reports
- [ ] 3.13.6 Software Licence Reports
- [ ] 3.13.7 Financial Reports
- [ ] 3.13.8 Audit Reports
- [ ] 3.13.9 Export Management enhancements
- [ ] 3.13.10 Saved Reports & Filters
