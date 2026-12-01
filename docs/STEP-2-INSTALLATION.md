# Step 2 installation: authentication, theme and permission update

## Before you start
1. Stop changing the existing project while installing this update.
2. Make a copy of your current `IT-Asset-Manager-2.0` folder.
3. Export the `it_asset_manager_2_0` database from phpMyAdmin as a backup.

## Apply the update
1. Extract this ZIP.
2. Copy the extracted `IT-Asset-Manager-2.0` contents into your existing project folder, allowing the Step 2 files to replace matching files.
3. Open `config/database.php`. The database default is already `it_asset_manager_2_0`. Enter your own MySQL password in `$pass` if you are not using the `DB_PASSWORD` environment variable. Do not share or commit that password.
4. In phpMyAdmin, select `it_asset_manager_2_0` > Import and run `database/migrations/002_step2_auth_and_asset_permissions.sql`.
5. Open `http://localhost/IT-Asset-Manager-2.0/public/` and test login, logout and the theme switch.

## What this step changes
- Username or email login.
- Five failed login attempts per identity + IP within 15 minutes triggers a temporary block.
- 30-minute idle session timeout and session ID regeneration after login.
- Light/dark theme toggle on login and authenticated pages; choice is stored in browser localStorage.
- Navigation links are shown according to the current user's permissions.
- Adds `assets.deactivate` to IT Admin and Super Admin. Does not grant `assets.delete` to IT Admin.
- Existing database records are preserved. No table is dropped or recreated.

## Important scope note
This is an authentication and UI foundation update. It does not yet implement the asset deactivation/delete screens or complete CRUD workflows. Those will be enforced at both the page and action level when the asset module is built. Do not treat hidden navigation links as security controls; every future endpoint must call `require_permission()`.

## If login attempts migration errors
Check that MySQL is running and the selected database is `it_asset_manager_2_0`. The project schema targets MySQL 8.0.16+. Do not import the original full `schema.sql` over a database that already contains data.
