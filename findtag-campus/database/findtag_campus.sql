-- =====================================================================
--  FindTag Campus – Smart Campus Recovery Network
--  MySQL / MariaDB database script (XAMPP)
--
--  Import in phpMyAdmin: Import tab → choose this file → Go.
--  It creates the database "findtag_campus", all tables and sample data.
--  WARNING: running it again resets all data.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS findtag_campus
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE findtag_campus;
SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS item_status_history;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS found_reports;
DROP TABLE IF EXISTS items;
DROP TABLE IF EXISTS collection_points;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. users : students (item owners) and campus staff (admins)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name      VARCHAR(100) NOT NULL,
  student_id     VARCHAR(20)  NULL UNIQUE,          -- NULL for staff
  email          VARCHAR(150) NOT NULL UNIQUE,
  phone          VARCHAR(20)  NULL,
  password_hash  VARCHAR(255) NOT NULL,             -- password_hash() / bcrypt
  role           ENUM('student','admin') NOT NULL DEFAULT 'student',
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. collection_points : authorised university drop-off counters
-- ---------------------------------------------------------------------
CREATE TABLE collection_points (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name           VARCHAR(100) NOT NULL,
  location       VARCHAR(150) NOT NULL,
  opening_hours  VARCHAR(100) NOT NULL,
  is_active      TINYINT(1)   NOT NULL DEFAULT 1,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. items : belongings registered by students, each with a QR tag
-- ---------------------------------------------------------------------
CREATE TABLE items (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL,
  item_name      VARCHAR(100) NOT NULL,
  category       VARCHAR(50)  NOT NULL,
  colour         VARCHAR(40)  NULL,
  brand          VARCHAR(60)  NULL,
  description    TEXT         NULL,                 -- private: owner & staff only
  tag_code       CHAR(12)     NOT NULL UNIQUE,      -- random code inside the QR
  status         ENUM('active','lost','found','at_point') NOT NULL DEFAULT 'active',
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_items_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_items_status (status)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. found_reports : submitted by finders (no account needed)
--    Also stores the deposit confirmation and private reference code.
-- ---------------------------------------------------------------------
CREATE TABLE found_reports (
  id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id              INT UNSIGNED NOT NULL,
  collection_point_id  INT UNSIGNED NOT NULL,
  found_location       VARCHAR(150) NOT NULL,
  found_at             DATETIME     NULL,
  description          TEXT         NOT NULL,
  photo_path           VARCHAR(255) NULL,
  finder_name          VARCHAR(100) NULL,            -- optional, staff only
  finder_contact       VARCHAR(150) NULL,            -- optional, staff only
  status               ENUM('pending','deposited','collected','cancelled') NOT NULL DEFAULT 'pending',
  reference_code       VARCHAR(20)  NULL UNIQUE,     -- e.g. FTC-8KQ4-ZM2T-7HWX
  deposited_at         DATETIME     NULL,
  deposited_by         INT UNSIGNED NULL,
  collected_at         DATETIME     NULL,
  collected_by         INT UNSIGNED NULL,
  created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reports_item  FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
  CONSTRAINT fk_reports_point FOREIGN KEY (collection_point_id) REFERENCES collection_points(id),
  CONSTRAINT fk_reports_dep   FOREIGN KEY (deposited_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_reports_col   FOREIGN KEY (collected_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_reports_status (status)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. notifications : in-app messages for item owners
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  title       VARCHAR(120) NOT NULL,
  message     VARCHAR(500) NOT NULL,
  link        VARCHAR(255) NULL,
  is_read     TINYINT(1)   NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notif_user (user_id, is_read)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. item_status_history : timeline used for recovery tracking
-- ---------------------------------------------------------------------
CREATE TABLE item_status_history (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id     INT UNSIGNED NOT NULL,
  status      VARCHAR(30)  NOT NULL,
  note        VARCHAR(255) NOT NULL,
  changed_by  INT UNSIGNED NULL,                    -- NULL = finder / system
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_hist_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
  CONSTRAINT fk_hist_user FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
--  SAMPLE DATA
-- =====================================================================

-- Administrator:  admin@findtag.edu    /  Admin@123
-- Demo student:   student@findtag.edu  /  Student@123
INSERT INTO users (full_name, student_id, email, phone, password_hash, role) VALUES
('Campus Admin',   NULL,         'admin@findtag.edu',   '03-5544 2000',
 '$2y$10$m6fH0xt25wbawkIfuqzm4ON/39e85RwZyImwjZ8lDUQDL7Vcc762i', 'admin'),
('Demo Student',   '2025123456', 'student@findtag.edu', '012-345 6789',
 '$2y$10$gtZJAmVKJ8g.Fka4.srqUuOu6SicJuDVOiaWcNHWC0dw.qJTIqFra', 'student');

INSERT INTO collection_points (name, location, opening_hours) VALUES
('Library Counter',            'Main Library, Ground Floor (Circulation Desk)', 'Mon–Fri 8:00 AM – 10:00 PM · Sat 9:00 AM – 5:00 PM'),
('Student Affairs Office',     'Chancellery Building, Level 1',                 'Mon–Fri 8:00 AM – 5:00 PM'),
('Security Office – Main Gate','Main Gate Guardhouse',                          'Open 24 hours, 7 days'),
('Faculty of Business Office', 'Faculty of Business, Block B, Level 2',         'Mon–Fri 8:30 AM – 4:30 PM');
