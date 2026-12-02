-- PhishGuard v2: scan history for the user area. Run once on an existing database (safe to re-run).
USE phishguard;
CREATE TABLE IF NOT EXISTS scans (
  id          BIGINT AUTO_INCREMENT PRIMARY KEY,
  id_number   VARCHAR(9)   NOT NULL,
  scan_type   ENUM('link','image') NOT NULL,
  target      VARCHAR(500) NOT NULL,          -- the link, or the screenshot's file name
  result      ENUM('safe','review','threat') NOT NULL,
  score       TINYINT UNSIGNED NOT NULL,     -- 0 (no risk) to 100 (high risk)
  reasons     VARCHAR(1000) NULL,
  created_at  DATETIME     NOT NULL,
  INDEX (id_number, created_at),
  INDEX (id_number, scan_type),
  INDEX (id_number, result)
) ENGINE=InnoDB;
