# Manual smoke checks
- [ ] Import `database/schema.sql` into a fresh MySQL 8.0.16+ database.
- [ ] Run `php bin/create-admin.php`; sign in; verify session rotates.
- [ ] Verify dashboard counters show zero on a clean database.
- [ ] Verify activity page shows login/logout events.
- [ ] Verify user without `activity.view` receives HTTP 403.
- [ ] Try invalid CSRF token on a POST form (future CRUD forms must include it); request must be rejected.
- [ ] Add test asset/employee data and validate dashboard warranty query.
- [ ] Attempt two open assignments for one asset; unique constraint must reject the second.
- [ ] Test depreciation for a purchase date in the future, zero cost, and end-of-life asset.
