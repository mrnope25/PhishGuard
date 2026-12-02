-- PhishGuard schema (MySQL 8 / MariaDB 10.4+)
CREATE DATABASE IF NOT EXISTS phishguard CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE phishguard;

CREATE TABLE IF NOT EXISTS users (
  id_number        VARCHAR(9)   NOT NULL PRIMARY KEY,           -- xxxx-xxxx
  first_name       VARCHAR(50)  NOT NULL,
  middle_name      VARCHAR(50)  NULL,
  family_name      VARCHAR(50)  NOT NULL,
  name_ext         VARCHAR(10)  NULL,                           -- Jr., Sr. or typed roman numeral
  birthdate        DATE         NOT NULL,
  age              TINYINT UNSIGNED NOT NULL,
  purok            VARCHAR(50)  NOT NULL,
  barangay         VARCHAR(50)  NOT NULL,
  city             VARCHAR(50)  NOT NULL,
  province         VARCHAR(50)  NOT NULL,
  country          VARCHAR(50)  NOT NULL,
  zip              CHAR(4)      NOT NULL,
  email            VARCHAR(100) NOT NULL UNIQUE,
  username         VARCHAR(20)  NOT NULL UNIQUE,
  password_hash    VARCHAR(255) NOT NULL,
  phone_enc        TEXT         NOT NULL,                       -- AES-256-GCM encrypted
  account_type     VARCHAR(30)  NOT NULL,
  scam_channel     VARCHAR(30)  NOT NULL,
  purpose          VARCHAR(200) NOT NULL,
  role             ENUM('user','admin') NOT NULL DEFAULT 'user',
  is_verified      TINYINT(1)   NOT NULL DEFAULT 0,
  consent_at       DATETIME     NOT NULL,
  created_at       DATETIME     NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS auth_answers (
  id_number     VARCHAR(9)  NOT NULL,
  question_id   TINYINT     NOT NULL,
  answer_hash   VARCHAR(255) NOT NULL,
  PRIMARY KEY (id_number, question_id),
  FOREIGN KEY (id_number) REFERENCES users(id_number) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS otps (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  id_number   VARCHAR(9)  NOT NULL,
  purpose     ENUM('register','login','reset') NOT NULL,
  code_hash   CHAR(64)    NOT NULL,
  attempts    TINYINT     NOT NULL DEFAULT 0,
  used        TINYINT(1)  NOT NULL DEFAULT 0,
  cancelled   TINYINT(1)  NOT NULL DEFAULT 0,
  expires_at  DATETIME    NOT NULL,
  created_at  DATETIME    NOT NULL,
  INDEX (id_number, purpose, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_history (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  id_number   VARCHAR(9)  NOT NULL,
  hash        VARCHAR(255) NOT NULL,
  created_at  DATETIME    NOT NULL,
  INDEX (id_number, id),
  FOREIGN KEY (id_number) REFERENCES users(id_number) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Lockout state keyed by the typed username so real and fake usernames behave identically.
CREATE TABLE IF NOT EXISTS login_state (
  username_key VARCHAR(100) NOT NULL PRIMARY KEY,
  fail_count   INT        NOT NULL DEFAULT 0,
  lock_until   DATETIME   NULL,
  alert_tier   TINYINT    NOT NULL DEFAULT 0,
  updated_at   DATETIME   NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ip_blocks (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  ip_address    VARCHAR(45) NOT NULL,
  blocked_until DATETIME    NOT NULL,
  created_at    DATETIME    NOT NULL,
  INDEX (ip_address, blocked_until)
) ENGINE=InnoDB;

-- Append-only: the app only INSERTs and SELECTs on this table.
CREATE TABLE IF NOT EXISTS activity_log (
  id             BIGINT AUTO_INCREMENT PRIMARY KEY,
  event_type     VARCHAR(40)  NOT NULL,
  username_typed VARCHAR(100) NULL,
  user_id        VARCHAR(9)   NULL,
  ip_address     VARCHAR(45)  NOT NULL,
  user_agent     VARCHAR(255) NULL,
  details        VARCHAR(255) NULL,
  created_at     DATETIME     NOT NULL,
  INDEX (event_type, created_at),
  INDEX (ip_address, created_at),
  INDEX (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS security_flags (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  pattern    VARCHAR(40)  NOT NULL,
  target     VARCHAR(100) NOT NULL,
  flag_date  DATE         NOT NULL,
  details    VARCHAR(255) NULL,
  created_at DATETIME     NOT NULL,
  UNIQUE KEY uniq_flag (pattern, target, flag_date)
) ENGINE=InnoDB;

-- Suggested least-privilege account (run as root, change the password):
-- CREATE USER 'phishguard_app'@'localhost' IDENTIFIED BY 'CHANGE_ME';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON phishguard.* TO 'phishguard_app'@'localhost';
-- REVOKE UPDATE, DELETE ON phishguard.activity_log FROM 'phishguard_app'@'localhost';

CREATE TABLE IF NOT EXISTS scans (
  id          BIGINT AUTO_INCREMENT PRIMARY KEY,
  id_number   VARCHAR(9)   NOT NULL,
  scan_type   ENUM('link','image') NOT NULL,
  target      VARCHAR(500) NOT NULL,
  result      ENUM('safe','review','threat') NOT NULL,
  score       TINYINT UNSIGNED NOT NULL,
  reasons     VARCHAR(1000) NULL,
  created_at  DATETIME     NOT NULL,
  INDEX (id_number, created_at),
  INDEX (id_number, scan_type),
  INDEX (id_number, result)
) ENGINE=InnoDB;
