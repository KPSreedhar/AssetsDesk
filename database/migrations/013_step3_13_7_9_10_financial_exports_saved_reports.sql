-- Step 3.13.7, 3.13.9 and 3.13.10
-- Run once against the existing IT Asset Manager database.
CREATE TABLE IF NOT EXISTS saved_reports (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 report_key VARCHAR(40) NOT NULL,
 report_name VARCHAR(120) NOT NULL,
 filters_json JSON NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_saved_reports_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_saved_reports_user_date(user_id,created_at),
 INDEX idx_saved_reports_key(report_key)
) ENGINE=InnoDB;
