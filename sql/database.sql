-- ============================================================================
--  Database setup for
--  "Responsive Multi-Page Business Website with Contact Enquiry System"
-- ----------------------------------------------------------------------------
--  This file is OPTIONAL: the application (php/db_connect.php) automatically
--  creates the database, tables and default admin account on first run.
--
--  You can still import this file in phpMyAdmin for a clean, reproducible
--  setup (http://localhost/phpmyadmin -> Import).
--
--  Tables:
--    enquiries     - contact form submissions
--    admin_users   - admin panel accounts
--    activity_log  - admin actions for auditing
-- ============================================================================

CREATE DATABASE IF NOT EXISTS business_site
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE business_site;

-- ----------------------------------------------------------------------------
--  Contact enquiries
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS enquiries (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL,
  phone      VARCHAR(20)  NOT NULL,
  subject    VARCHAR(150) NOT NULL DEFAULT '',
  message    TEXT         NOT NULL,
  status     ENUM('new','read','replied','archived') NOT NULL DEFAULT 'new',
  ip_address VARCHAR(45)  DEFAULT NULL,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_status (status),
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
--  Admin users
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL,
  role          ENUM('admin','staff') NOT NULL DEFAULT 'admin',
  last_login    DATETIME DEFAULT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
--  Admin activity log
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_log (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id   INT UNSIGNED DEFAULT NULL,
  action     VARCHAR(100) NOT NULL,
  details    TEXT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_admin (admin_id),
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
--  Default admin account
--    Username: admin
--    Password: admin123   (change it from Admin -> Settings after first login)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO admin_users (id, username, password_hash, full_name, email, role) VALUES
(1, 'admin', '$2y$10$8QrKLbBYfbngim3MexTEBO8SHLSQSS0QEVKO9ytFIRLB.T/xoQWqq', 'Site Administrator', 'admin@creativewebinfotech.com', 'admin');

-- ----------------------------------------------------------------------------
--  Sample enquiries (only inserted once; safe to re-run)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO enquiries (id, name, email, phone, subject, message, status) VALUES
(1, 'Rahul Sharma', 'rahul.sharma@example.com', '9876543210', 'Website development enquiry',
    'Hello, I would like to know more about your web development services. Please get back to me.', 'new'),
(2, 'Priya Patel', 'priya.patel@example.com', '9123456780', 'Request for a quote',
    'We need a responsive business website for our company. Can you share a quote?', 'read');
