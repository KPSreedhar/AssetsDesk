# Step 3.10.1 – Activity Log Navigation

## What changed
- The Activity Log page (`public/activity.php`) and its `activity.view` permission were already present in this project.
- The Governance navigation group was also already present in the shared sidebar layout.
- The sidebar did not have its own vertical scrolling, so lower navigation entries could fall below the visible screen on shorter displays.
- Added vertical scrolling to the sidebar, with a restrained scrollbar and non-shrinking brand/account footer.

## No database migration
No database changes are required for this step.

## Installation
1. Back up the current project folder.
2. Extract this ZIP over the existing project.
3. Preserve your existing `config/database.php` and `vendor/` directory.
4. Refresh the application. If the old stylesheet is cached, use Ctrl+F5.

## Verification
1. Sign in as a user with the `activity.view` permission.
2. Scroll inside the left sidebar.
3. Confirm the GOVERNANCE section and Activity log link are visible below Operations.
4. Open Activity log and confirm the existing log page still loads.
5. Confirm Dashboard > View all still opens the same Activity Log page.

## Important
The Users & roles link is already conditionally present in the sidebar for users with `users.manage`, but `public/users.php` is not yet implemented in this ZIP. User Management is a separate upcoming step. This delivery does not add or change user-management functionality.
