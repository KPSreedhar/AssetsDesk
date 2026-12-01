-- IT Asset Manager 2.0 | MySQL 8.0.16+
-- Import into an EMPTY database. InnoDB + utf8mb4 throughout.
CREATE DATABASE IF NOT EXISTS it_asset_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE it_asset_manager;
SET NAMES utf8mb4;

CREATE TABLE roles (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(50) NOT NULL UNIQUE,
 description VARCHAR(255) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE permissions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 permission_key VARCHAR(100) NOT NULL UNIQUE,
 description VARCHAR(255) NULL
) ENGINE=InnoDB;
CREATE TABLE role_permissions (
 role_id BIGINT UNSIGNED NOT NULL, permission_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(role_id, permission_id),
 CONSTRAINT fk_rp_role FOREIGN KEY(role_id) REFERENCES roles(id) ON DELETE CASCADE,
 CONSTRAINT fk_rp_permission FOREIGN KEY(permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 role_id BIGINT UNSIGNED NOT NULL,
 full_name VARCHAR(120) NOT NULL,
 username VARCHAR(80) NOT NULL UNIQUE,
 email VARCHAR(190) NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 last_login_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_users_role FOREIGN KEY(role_id) REFERENCES roles(id)
) ENGINE=InnoDB;
CREATE TABLE departments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE locations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL UNIQUE,
 address VARCHAR(500) NULL, is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;
CREATE TABLE employees (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 employee_code VARCHAR(60) NOT NULL UNIQUE,
 full_name VARCHAR(150) NOT NULL,
 email VARCHAR(190) NULL UNIQUE,
 office365_account_id VARCHAR(190) NULL UNIQUE,
 department_id BIGINT UNSIGNED NULL,
 location_id BIGINT UNSIGNED NULL,
 employment_type ENUM('FullTime','PartTime','Intern','Contract') NOT NULL DEFAULT 'FullTime',
 employment_status ENUM('Preboarding','Active','NoticePeriod','Exited') NOT NULL DEFAULT 'Active',
 joining_date DATE NULL, exit_date DATE NULL, phone VARCHAR(30) NULL,
 notes TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_emp_dept FOREIGN KEY(department_id) REFERENCES departments(id) ON DELETE SET NULL,
 CONSTRAINT fk_emp_loc FOREIGN KEY(location_id) REFERENCES locations(id) ON DELETE SET NULL,
 INDEX idx_employee_name(full_name), INDEX idx_employee_status(employment_status)
) ENGINE=InnoDB;
CREATE TABLE vendors (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(160) NOT NULL UNIQUE,
 contact_name VARCHAR(120) NULL, email VARCHAR(190) NULL, phone VARCHAR(40) NULL,
 gst_number VARCHAR(20) NULL, address TEXT NULL, notes TEXT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE asset_categories (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE,
 useful_life_months SMALLINT UNSIGNED NOT NULL DEFAULT 48,
 depreciation_method ENUM('StraightLine','None') NOT NULL DEFAULT 'StraightLine',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE purchase_orders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 po_number VARCHAR(80) NOT NULL UNIQUE, vendor_id BIGINT UNSIGNED NULL,
 order_date DATE NOT NULL, expected_date DATE NULL,
 status ENUM('Draft','Pending','Approved','PartiallyReceived','Received','Cancelled','PartiallyReceivedClosed') NOT NULL DEFAULT 'Draft',
 currency CHAR(3) NOT NULL DEFAULT 'INR', subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
 tax_amount DECIMAL(14,2) NOT NULL DEFAULT 0, total_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
 notes TEXT NULL, cancellation_reason VARCHAR(500) NULL, cancellation_notes TEXT NULL,
 cancelled_at DATETIME NULL, cancelled_by BIGINT UNSIGNED NULL, closure_reason VARCHAR(500) NULL, closed_at DATETIME NULL, closed_by BIGINT UNSIGNED NULL, created_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_po_vendor FOREIGN KEY(vendor_id) REFERENCES vendors(id) ON DELETE SET NULL,
 CONSTRAINT fk_po_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_po_cancelled_by FOREIGN KEY(cancelled_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_po_closed_by FOREIGN KEY(closed_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_po_status(status), INDEX idx_po_date(order_date)
) ENGINE=InnoDB;
CREATE TABLE purchase_order_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, purchase_order_id BIGINT UNSIGNED NOT NULL,
 category_id BIGINT UNSIGNED NULL, description VARCHAR(255) NOT NULL,
 quantity INT UNSIGNED NOT NULL, unit_price DECIMAL(14,2) NOT NULL, tax_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
 received_quantity INT UNSIGNED NOT NULL DEFAULT 0, closed_quantity INT UNSIGNED NOT NULL DEFAULT 0,
 CONSTRAINT fk_poi_po FOREIGN KEY(purchase_order_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
 CONSTRAINT fk_poi_category FOREIGN KEY(category_id) REFERENCES asset_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE goods_receipts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, receipt_number VARCHAR(80) NOT NULL UNIQUE,
 purchase_order_id BIGINT UNSIGNED NOT NULL, received_date DATE NOT NULL, delivery_note_number VARCHAR(120) NULL,
 invoice_number VARCHAR(100) NULL, invoice_date DATE NULL, remarks TEXT NULL, received_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_gr_po FOREIGN KEY(purchase_order_id) REFERENCES purchase_orders(id),
 CONSTRAINT fk_gr_user FOREIGN KEY(received_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_gr_po(purchase_order_id), INDEX idx_gr_date(received_date)
) ENGINE=InnoDB;
CREATE TABLE goods_receipt_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, goods_receipt_id BIGINT UNSIGNED NOT NULL,
 purchase_order_item_id BIGINT UNSIGNED NOT NULL, quantity INT UNSIGNED NOT NULL,
 track_as_asset TINYINT(1) NOT NULL DEFAULT 0, category_id BIGINT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_gri_receipt FOREIGN KEY(goods_receipt_id) REFERENCES goods_receipts(id),
 CONSTRAINT fk_gri_po_item FOREIGN KEY(purchase_order_item_id) REFERENCES purchase_order_items(id),
 CONSTRAINT fk_gri_category FOREIGN KEY(category_id) REFERENCES asset_categories(id) ON DELETE SET NULL,
 INDEX idx_gri_po_item(purchase_order_item_id)
) ENGINE=InnoDB;
CREATE TABLE assets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 asset_tag VARCHAR(80) NOT NULL UNIQUE, qr_payload VARCHAR(255) NOT NULL UNIQUE,
 category_id BIGINT UNSIGNED NOT NULL, purchase_order_item_id BIGINT UNSIGNED NULL, goods_receipt_item_id BIGINT UNSIGNED NULL,
 vendor_id BIGINT UNSIGNED NULL, location_id BIGINT UNSIGNED NULL,
 manufacturer VARCHAR(120) NULL, model VARCHAR(150) NULL, serial_number VARCHAR(150) NULL,
 hostname VARCHAR(150) NULL, status ENUM('InStock','Assigned','UnderMaintenance','Damaged','Retired','Lost') NOT NULL DEFAULT 'InStock',
 condition_status ENUM('New','Good','Fair','Poor') NOT NULL DEFAULT 'Good',
 purchase_date DATE NULL, purchase_cost DECIMAL(14,2) NOT NULL DEFAULT 0,
 salvage_value DECIMAL(14,2) NOT NULL DEFAULT 0, useful_life_months SMALLINT UNSIGNED NOT NULL DEFAULT 48,
 warranty_start DATE NULL, warranty_end DATE NULL, invoice_number VARCHAR(100) NULL,
 invoice_date DATE NULL, po_number VARCHAR(80) NULL, is_insured TINYINT(1) NOT NULL DEFAULT 0,
 notes TEXT NULL, created_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_asset_category FOREIGN KEY(category_id) REFERENCES asset_categories(id),
 CONSTRAINT fk_asset_poi FOREIGN KEY(purchase_order_item_id) REFERENCES purchase_order_items(id) ON DELETE SET NULL,
 CONSTRAINT fk_asset_goods_receipt_item FOREIGN KEY(goods_receipt_item_id) REFERENCES goods_receipt_items(id) ON DELETE SET NULL,
 CONSTRAINT fk_asset_vendor FOREIGN KEY(vendor_id) REFERENCES vendors(id) ON DELETE SET NULL,
 CONSTRAINT fk_asset_location FOREIGN KEY(location_id) REFERENCES locations(id) ON DELETE SET NULL,
 CONSTRAINT fk_asset_creator FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_asset_status(status), INDEX idx_asset_warranty(warranty_end), INDEX idx_asset_serial(serial_number), INDEX idx_asset_model(model)
) ENGINE=InnoDB;
CREATE TABLE asset_assignments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, asset_id BIGINT UNSIGNED NOT NULL,
 employee_id BIGINT UNSIGNED NOT NULL, assigned_by BIGINT UNSIGNED NULL,
 assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, returned_at DATETIME NULL,
 returned_to BIGINT UNSIGNED NULL, condition_out ENUM('New','Good','Fair','Poor') NOT NULL DEFAULT 'Good',
 condition_in ENUM('New','Good','Fair','Poor') NULL, assignment_notes TEXT NULL, return_notes TEXT NULL,
 active_asset_id BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN returned_at IS NULL THEN asset_id ELSE NULL END) STORED,
 CONSTRAINT fk_assign_asset FOREIGN KEY(asset_id) REFERENCES assets(id),
 CONSTRAINT fk_assign_employee FOREIGN KEY(employee_id) REFERENCES employees(id),
 CONSTRAINT fk_assign_by FOREIGN KEY(assigned_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_return_by FOREIGN KEY(returned_to) REFERENCES users(id) ON DELETE SET NULL,
 UNIQUE KEY uq_one_open_assignment(active_asset_id), INDEX idx_assign_employee(employee_id), INDEX idx_assign_dates(assigned_at,returned_at)
) ENGINE=InnoDB;
CREATE TABLE asset_maintenance (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, asset_id BIGINT UNSIGNED NOT NULL,
 vendor_id BIGINT UNSIGNED NULL, reported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 sent_at DATE NULL, received_at DATE NULL,
 issue_description TEXT NOT NULL,
 status ENUM('Reported','SentToVendor','InProgress','WaitingForParts','Completed','Cancelled') NOT NULL DEFAULT 'Reported',
 repair_cost DECIMAL(14,2) NOT NULL DEFAULT 0, warranty_claim TINYINT(1) NOT NULL DEFAULT 0,
 resolution TEXT NULL, created_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_maint_asset FOREIGN KEY(asset_id) REFERENCES assets(id),
 CONSTRAINT fk_maint_vendor FOREIGN KEY(vendor_id) REFERENCES vendors(id) ON DELETE SET NULL,
 CONSTRAINT fk_maint_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_maint_status(status)
) ENGINE=InnoDB;
CREATE TABLE software_licenses (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, software_name VARCHAR(160) NOT NULL,
 software_version VARCHAR(80) NULL, edition VARCHAR(100) NULL, vendor_id BIGINT UNSIGNED NULL, license_type ENUM('Subscription','Perpetual','OEM','Free','Other') NOT NULL DEFAULT 'Subscription',
 license_key_encrypted TEXT NULL, total_seats INT UNSIGNED NOT NULL DEFAULT 1,
 purchase_date DATE NULL, expiry_date DATE NULL, purchase_cost DECIMAL(14,2) NOT NULL DEFAULT 0,
 status ENUM('Active','Expired','Cancelled') NOT NULL DEFAULT 'Active', notes TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_license_vendor FOREIGN KEY(vendor_id) REFERENCES vendors(id) ON DELETE SET NULL,
 INDEX idx_license_expiry(expiry_date)
) ENGINE=InnoDB;
CREATE TABLE software_allocations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, license_id BIGINT UNSIGNED NOT NULL,
 employee_id BIGINT UNSIGNED NOT NULL, asset_id BIGINT UNSIGNED NULL, allocated_by BIGINT UNSIGNED NULL, released_by BIGINT UNSIGNED NULL,
 allocated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, revoked_at DATETIME NULL, release_reason VARCHAR(500) NULL, allocation_notes TEXT NULL,
 CONSTRAINT fk_sa_asset FOREIGN KEY(asset_id) REFERENCES assets(id) ON DELETE SET NULL,
 CONSTRAINT fk_sa_released_by FOREIGN KEY(released_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_sa_license FOREIGN KEY(license_id) REFERENCES software_licenses(id),
 CONSTRAINT fk_sa_employee FOREIGN KEY(employee_id) REFERENCES employees(id),
 CONSTRAINT fk_sa_user FOREIGN KEY(allocated_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_sa_license_active(license_id,revoked_at), INDEX idx_sa_employee(employee_id), INDEX idx_sa_asset(asset_id)
) ENGINE=InnoDB;
CREATE TABLE software_license_renewals (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, license_id BIGINT UNSIGNED NOT NULL,
 previous_expiry_date DATE NULL, new_expiry_date DATE NOT NULL, renewal_date DATE NOT NULL,
 renewal_cost DECIMAL(14,2) NOT NULL DEFAULT 0, vendor_id BIGINT UNSIGNED NULL, reference_number VARCHAR(120) NULL, notes TEXT NULL, created_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_slr_license FOREIGN KEY(license_id) REFERENCES software_licenses(id) ON DELETE CASCADE,
 CONSTRAINT fk_slr_vendor FOREIGN KEY(vendor_id) REFERENCES vendors(id) ON DELETE SET NULL,
 CONSTRAINT fk_slr_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_slr_license_date(license_id,renewal_date)
) ENGINE=InnoDB;
CREATE TABLE notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NULL,
 type VARCHAR(60) NOT NULL, title VARCHAR(180) NOT NULL, message TEXT NOT NULL,
 entity_type VARCHAR(60) NULL, entity_id BIGINT UNSIGNED NULL,
 scheduled_for DATETIME NULL, read_at DATETIME NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_notification_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_notification_user_read(user_id,read_at), INDEX idx_notification_schedule(scheduled_for)
) ENGINE=InnoDB;
CREATE TABLE activity_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NULL,
 event_type VARCHAR(80) NOT NULL, entity_type VARCHAR(80) NOT NULL, entity_id BIGINT UNSIGNED NULL,
 entity_label VARCHAR(180) NULL, action_summary VARCHAR(255) NOT NULL,
 before_data JSON NULL, after_data JSON NULL, changed_fields JSON NULL,
 ip_address VARCHAR(45) NULL, user_agent VARCHAR(500) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_log_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_log_entity(entity_type,entity_id), INDEX idx_log_user_date(user_id,created_at), INDEX idx_log_date(created_at), INDEX idx_log_event(event_type)
) ENGINE=InnoDB;
CREATE TABLE import_batches (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NULL,
 entity_type VARCHAR(60) NOT NULL, original_filename VARCHAR(255) NOT NULL,
 total_rows INT UNSIGNED NOT NULL DEFAULT 0, successful_rows INT UNSIGNED NOT NULL DEFAULT 0,
 failed_rows INT UNSIGNED NOT NULL DEFAULT 0, result_details JSON NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_import_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO roles(name,description) VALUES
 ('Super Admin','Full access including user and role administration'),
 ('IT Admin','Manage assets, employees and operational workflows'),
 ('IT Auditor','Read-only access to records and audit history');
INSERT INTO permissions(permission_key,description) VALUES
 ('dashboard.view','View dashboard'),('assets.view','View assets'),('assets.manage','Create and update assets'),
 ('assets.delete','Retire or delete assets'),('assignments.manage','Assign and return assets'),
 ('employees.manage','Manage employee records'),('procurement.manage','Manage purchase orders and vendors'),
 ('maintenance.manage','Manage repairs'),('software.manage','Manage software licenses'),
 ('reports.view','View and export reports'),('activity.view','View audit history'),('users.manage','Manage system users and roles');
INSERT INTO role_permissions(role_id,permission_id)
 SELECT r.id,p.id FROM roles r CROSS JOIN permissions p WHERE r.name='Super Admin';
INSERT INTO role_permissions(role_id,permission_id)
 SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key NOT IN ('users.manage','assets.delete') WHERE r.name='IT Admin';
INSERT INTO role_permissions(role_id,permission_id)
 SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key IN ('dashboard.view','assets.view','reports.view','activity.view') WHERE r.name='IT Auditor';
INSERT INTO asset_categories(name,useful_life_months) VALUES
 ('Laptop',48),('Desktop',60),('Monitor',60),('Printer',60),('Keyboard',36),('Mouse',24),('Docking Station',48),('Mobile Phone',36),('Other',48);
-- Create the first administrator securely with: php bin/create-admin.php
