-- ============================================================
-- Contact Manager — database schema
-- Database: contact_manager
--
-- HOW TO USE (XAMPP):
--   1. Open phpMyAdmin (http://localhost/phpmyadmin)
--   2. Click "Import", choose this file, click "Go"
--   3. The database, table and sample data are created for you
--
-- TABLE:
--   contacts — one row per contact (name, phone, email, group,
--   favourite star, notes)
-- ============================================================

CREATE DATABASE IF NOT EXISTS contact_manager
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE contact_manager;

-- -------------------------
-- Table: contacts
-- -------------------------
CREATE TABLE IF NOT EXISTS contacts (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  full_name  VARCHAR(100) NOT NULL,
  phone      VARCHAR(20)  NOT NULL UNIQUE,
  email      VARCHAR(150) NULL UNIQUE,
  `group`    ENUM('Family','Friends','Work','Other') NOT NULL DEFAULT 'Other',
  favourite  TINYINT(1)   NOT NULL DEFAULT 0,
  notes      VARCHAR(500) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
             ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- SAMPLE DATA — 8 contacts (Family, Friends, Work, Other)
-- Phones are in the Pakistani format: 03XX-XXXXXXX
-- ============================================================

INSERT INTO contacts (full_name, phone, email, `group`, favourite, notes) VALUES
  ('Ahmed Raza',      '0301-2345678', 'ahmed.raza@gmail.com',      'Family',  1, 'Elder brother — call on weekends.'),
  ('Fatima Noor',     '0321-7654321', 'fatima.noor@gmail.com',     'Friends', 1, 'University friend, BSCS classmate.'),
  ('Bilal Ahmed',     '0333-1122334', 'bilal.ahmed@company.com',   'Work',    0, 'Office colleague — project lead.'),
  ('Ayesha Khan',     '0345-5566778', 'ayesha.khan@gmail.com',     'Friends', 0, 'Met at the coding bootcamp.'),
  ('Usman Ali',       '0300-9988776', NULL,                        'Family',  0, 'Cousin — lives in Lahore.'),
  ('Zainab Tariq',    '0312-4455667', 'zainab.tariq@company.com',  'Work',    1, 'Manager — only call during office hours.'),
  ('Hassan Malik',    '0322-3344556', 'hassan.malik@gmail.com',    'Friends', 0, 'Childhood friend from Gujrat.'),
  ('Maryam Siddiqui', '0331-7788990', 'maryam.siddiqui@gmail.com', 'Other',   0, 'Neighbour — borrowed my charger.');
