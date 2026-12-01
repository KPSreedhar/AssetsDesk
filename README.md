# IT Asset Manager 2.0

A new, independent rebuild of the supplied IT Assets Manager. The original ZIP/repository is not modified. This edition uses PHP + MySQL 8 and is designed to run locally first (XAMPP) and later behind the company's internal network.

## Technology
- PHP 8.2+ (tested for syntax with PHP 8.4)
- MySQL 8.0.16+ / phpMyAdmin
- PDO with native prepared statements
- Bootstrap 5.3, Bootstrap Icons, custom responsive CSS
- MVC-inspired structure, server-rendered pages

## Current build status
This is the **Phase 1 foundation build**, not a claim that every planned workflow is already implemented. It includes the new relational schema, role/permission seed data, secure login foundation, session/CSRF helpers, audit-log service, dashboard with live database metrics, activity-log page, initial responsive UI, straight-line depreciation helper, and database ER diagram. Remaining feature modules are listed in `docs/ROADMAP.md` and must be implemented and tested before production use.

## Local setup (XAMPP)
1. Install PHP 8.2+ and MySQL 8.0.16+ (XAMPP's bundled MariaDB may not support every MySQL 8 collation/feature; use a compatible MySQL 8 server for the supplied schema).
2. Copy this folder to `C:\xampp\htdocs\IT-Asset-Manager-2.0`.
3. Start Apache and MySQL.
4. Open phpMyAdmin, create database `it_asset_manager_2_0`, select it, then import `database/schema.sql`. The schema file creates `it_asset_manager` by default. For your existing `it_asset_manager_2_0` database, remove/comment the `CREATE DATABASE` and `USE it_asset_manager` lines before importing, or use the migration already applied to that database. Do not import the full schema again if tables already exist.
5. Set database credentials using environment variables (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`). For a simple local setup, edit `config/database.php` or set variables in the Apache environment. Never commit real credentials.
6. From the project root, create the first admin using CLI: `php bin/create-admin.php`. Use a unique password of at least 12 characters.
7. Open `http://localhost/IT-Asset-Manager-2.0/public/`.

For the PHP built-in server: from the project root run `php -S 127.0.0.1:8000 -t public`, then visit `http://127.0.0.1:8000`.

## Database files
- `database/schema.sql`: complete initial MySQL schema.
- `database/diagrams/itam-erd.png`: visual ER diagram.
- `database/diagrams/itam-erd.dot`: editable Graphviz source.
- `docs/DATABASE.md`: table-by-table explanation and relationship notes.

## Security notes
- Use HTTPS before LAN deployment; keep the app behind the corporate firewall/VPN.
- Set a strong unique admin password; do not use the old application's default credentials.
- Restrict access to `storage/`, `config/`, `database/`, `bin/`, and source directories at the web-server level. Only `public/` should be the document root.
- Configure backups and test restores before loading company data.
- Audit records are application-level records. Ensure every future create/update/delete workflow calls `audit()` in the same database transaction as its business change.
- This starter does not yet implement email delivery, scheduled warranty jobs, QR camera scanning, complete CRUD screens, or full import/export. See roadmap.

## Project layout
`app/` core helpers and business services; `config/` connection; `database/` schema and ERD; `public/` web entry points/static assets; `resources/views/` layouts; `bin/` CLI utilities; `docs/` design notes.


## Step 2 update
See `docs/STEP-2-INSTALLATION.md` for the authentication, theme and permission update.


## Step 2 update
See `docs/STEP-2-INSTALLATION.md` for the authentication, theme and permission update.
