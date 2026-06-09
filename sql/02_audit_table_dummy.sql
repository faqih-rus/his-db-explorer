-- =====================================================================
-- 02_audit_table_dummy.sql  (OPSIONAL untuk 4B)
-- Tabel audit DUMMY + user audit_writer DUMMY (INSERT-only).
-- Default scaffold memakai FILE LOG lokal; tabel ini hanya bila Anda ingin
-- menguji konsep audit_writer (INSERT-only) di DB dummy.
-- Letakkan di DATABASE TERPISAH dari data HIS dummy bila bisa, mis. `dbx_audit_dummy`.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `dbx_audit_dummy`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dbx_audit_dummy`.`audit_event` (
  `audit_id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_group_id`    CHAR(36) NULL,           -- tautkan export_attempt -> success/failed
  `event_type`        VARCHAR(24) NOT NULL,    -- browse|struktur|index|filter|export_attempt|export_success|export_failed
  `ts`                DATETIME NOT NULL,
  `username`          VARCHAR(64) NULL,
  `nama_lengkap`      VARCHAR(128) NULL,
  `user_origin`       VARCHAR(16) NULL,        -- internal_rs|sismedika|unknown  (AUDIT-only)
  `organization_name` VARCHAR(64) NULL,
  `group_level`       VARCHAR(32) NULL,        -- IT Administrator
  `ip`                VARCHAR(45) NULL,
  `db_name`           VARCHAR(64) NULL,
  `table_name`        VARCHAR(64) NULL,
  `filter_summary`    VARCHAR(512) NULL,       -- nilai sensitif sudah masked/hash
  `operator`          VARCHAR(16) NULL,
  `columns_exported`  VARCHAR(1024) NULL,
  `row_count`         INT NULL,
  `nik_noka_included` TINYINT(1) NULL,
  `file_format`       VARCHAR(8) NULL,
  `reason_text`       VARCHAR(255) NULL,
  `over_soft_cap`     TINYINT(1) NULL,
  `error_code`        VARCHAR(64) NULL,
  PRIMARY KEY (`audit_id`),
  KEY `idx_group` (`event_group_id`),
  KEY `idx_ts` (`ts`),
  KEY `idx_type` (`event_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User audit_writer DUMMY: INSERT-only (append-only). TANPA SELECT/UPDATE/DELETE.
CREATE USER IF NOT EXISTS 'dbexplorer_audit_writer_dummy'@'localhost'
  IDENTIFIED BY '<SET_STRONG_PASSWORD_AUDIT>';
GRANT INSERT ON `dbx_audit_dummy`.`audit_event` TO 'dbexplorer_audit_writer_dummy'@'localhost';
FLUSH PRIVILEGES;
SHOW GRANTS FOR 'dbexplorer_audit_writer_dummy'@'localhost';
