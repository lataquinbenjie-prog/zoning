-- Database for Zoning Clearance System
-- Separates the two clearance types into their own tables:
--   1) business_clearances
--   2) locational_clearances

CREATE DATABASE IF NOT EXISTS `db_zoning`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_general_ci;

USE `db_zoning`;

-- --------------------------------------------------------
-- Users (system accounts)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `username` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','user') NOT NULL DEFAULT 'user',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` VARCHAR(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Reference: business/project types
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `business_types` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_type_name` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_business_type_name` (`business_type_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Reference: addresses / barangays
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `addresses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `address_name` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_address_name` (`address_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- 1) BUSINESS ZONING CLEARANCES (separate table)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `business_clearances` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `control_no` VARCHAR(100) NOT NULL,
  `clearance_type` VARCHAR(50) NOT NULL DEFAULT 'Business Zoning Clearance',
  `applicant_name` VARCHAR(255) NOT NULL,      -- Business name
  `owner_name` VARCHAR(255) DEFAULT NULL,        -- Owner name
  `address` VARCHAR(255) DEFAULT NULL,          -- Business address
  `location` VARCHAR(255) DEFAULT NULL,          -- (mirrors address for business)
  `lot_no` VARCHAR(100) DEFAULT NULL,
  `distance` VARCHAR(50) NOT NULL DEFAULT 'WITHIN 100 METERS',
  `tct_no` VARCHAR(100) DEFAULT NULL,
  `project_type` VARCHAR(255) DEFAULT NULL,     -- Type of business
  `land_use` VARCHAR(255) DEFAULT NULL,
  `floor_area` VARCHAR(100) DEFAULT NULL,
  `remarks` TEXT DEFAULT NULL,
  `status` ENUM('Pending','Approved','Denied') NOT NULL DEFAULT 'Pending',
  `date_filed` DATE DEFAULT NULL,
  `or_no` VARCHAR(100) DEFAULT NULL,
  `issued_at` VARCHAR(255) DEFAULT NULL,
  `amount_paid` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `created_by` VARCHAR(150) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_business_control_no` (`control_no`),
  KEY `idx_business_status` (`status`),
  KEY `idx_business_date_filed` (`date_filed`),
  KEY `idx_business_applicant` (`applicant_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- 2) LOCATIONAL CLEARANCES (separate table)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `locational_clearances` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `control_no` VARCHAR(100) NOT NULL,
  `clearance_type` VARCHAR(50) NOT NULL DEFAULT 'Locational Clearance',
  `applicant_name` VARCHAR(255) NOT NULL,      -- Applicant name
  `owner_name` VARCHAR(255) DEFAULT NULL,        -- Name of corporation
  `address` VARCHAR(255) DEFAULT NULL,          -- Applicant address
  `location` VARCHAR(255) DEFAULT NULL,          -- Project location (barangay)
  `lot_no` VARCHAR(100) DEFAULT NULL,
  `distance` VARCHAR(50) NOT NULL DEFAULT 'WITHIN 100 METERS',
  `tct_no` VARCHAR(100) DEFAULT NULL,            -- Right over land (TCT/OCT No.)
  `project_type` VARCHAR(255) DEFAULT NULL,     -- Project type / use
  `land_use` VARCHAR(255) DEFAULT NULL,         -- Land use / zone classification
  `floor_area` VARCHAR(100) DEFAULT NULL,
  `remarks` TEXT DEFAULT NULL,
  `status` ENUM('Pending','Approved','Denied') NOT NULL DEFAULT 'Pending',
  `date_filed` DATE DEFAULT NULL,
  `or_no` VARCHAR(100) DEFAULT NULL,
  `issued_at` VARCHAR(255) DEFAULT NULL,
  `amount_paid` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `created_by` VARCHAR(150) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_locational_control_no` (`control_no`),
  KEY `idx_locational_status` (`status`),
  KEY `idx_locational_date_filed` (`date_filed`),
  KEY `idx_locational_applicant` (`applicant_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Optional: seed common barangays/addresses (edit as needed)
-- --------------------------------------------------------
INSERT IGNORE INTO `addresses` (`address_name`) VALUES
  ('Poblacion'),
  ('Badiangan'),
  ('Bagongbong'),
  ('Bansag'),
  ('Binaba-an'),
  ('Cabugao'),
  ('Caguisanan'),
  ('Caloy-ahan'),
  ('Caninguan'),
  ('Cansilayan'),
  ('Daanbanwa'),
  ('Gines'),
  ('Jayubo'),
  ('Legayada'),
  ('Lumanay'),
  ('Malamhay'),
  ('Maribong'),
  ('Pangian'),
  ('Pungsod'),
  ('Sibacungan'),
  ('Tuburan');

-- --------------------------------------------------------
-- Optional: seed business types from the app's list
-- --------------------------------------------------------
INSERT IGNORE INTO `business_types` (`business_type_name`) VALUES
  ('Sari-Sari Store'),
  ('Eatery / Carinderia'),
  ('General Merchandise'),
  ('Hardware'),
  ('Pharmacy'),
  ('Rice Retailer'),
  ('Bakery'),
  ('Motorcycle Repair Shop'),
  ('Agricultural Supply');
