-- ============================================================
-- Hospital Management System - Database DDL Script
-- Database: hospital_management_system
-- ============================================================

CREATE DATABASE IF NOT EXISTS `hospital_management_system`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `hospital_management_system`;

-- ============================================================
-- Table: settings
-- ============================================================
CREATE TABLE IF NOT EXISTS `settings` (
  `id`               INT(11) NOT NULL AUTO_INCREMENT,
  `hospital_name`    VARCHAR(255) NOT NULL DEFAULT 'City Hospital',
  `hospital_email`   VARCHAR(255) DEFAULT NULL,
  `hospital_phone`   VARCHAR(50)  DEFAULT NULL,
  `hospital_address` TEXT         DEFAULT NULL,
  `hospital_logo`    VARCHAR(255) DEFAULT 'default_logo.png',
  `currency`         VARCHAR(10)  NOT NULL DEFAULT 'USD',
  `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: users
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT(11) NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(255) NOT NULL,
  `email`      VARCHAR(255) NOT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `role`       ENUM('admin','doctor','receptionist') NOT NULL DEFAULT 'receptionist',
  `phone`      VARCHAR(50)  DEFAULT NULL,
  `avatar`     VARCHAR(255) DEFAULT 'default_avatar.png',
  `status`     TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1=active, 0=inactive',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: departments
-- ============================================================
CREATE TABLE IF NOT EXISTS `departments` (
  `id`          INT(11) NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(255) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: doctors
-- ============================================================
CREATE TABLE IF NOT EXISTS `doctors` (
  `id`                INT(11) NOT NULL AUTO_INCREMENT,
  `user_id`           INT(11) DEFAULT NULL,
  `department_id`     INT(11) DEFAULT NULL,
  `name`              VARCHAR(255) NOT NULL,
  `specialization`    VARCHAR(255) NOT NULL,
  `phone`             VARCHAR(50)  DEFAULT NULL,
  `email`             VARCHAR(255) DEFAULT NULL,
  `available_days`    VARCHAR(255) DEFAULT NULL COMMENT 'Comma separated: Mon,Tue,Wed',
  `available_from`    TIME DEFAULT NULL,
  `available_to`      TIME DEFAULT NULL,
  `consultation_fees` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `qualification`     VARCHAR(255) DEFAULT NULL,
  `experience_years`  INT(11) DEFAULT 0,
  `bio`               TEXT DEFAULT NULL,
  `avatar`            VARCHAR(255) DEFAULT 'default_doctor.png',
  `status`            TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1=active, 0=inactive',
  `created_at`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_doctor_user`       (`user_id`),
  KEY `fk_doctor_department` (`department_id`),
  CONSTRAINT `fk_doctor_user`       FOREIGN KEY (`user_id`)       REFERENCES `users`       (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_doctor_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: patients
-- ============================================================
CREATE TABLE IF NOT EXISTS `patients` (
  `id`              INT(11) NOT NULL AUTO_INCREMENT,
  `patient_number`  VARCHAR(50) NOT NULL,
  `full_name`       VARCHAR(255) NOT NULL,
  `gender`          ENUM('Male','Female','Other') NOT NULL DEFAULT 'Male',
  `dob`             DATE DEFAULT NULL,
  `age`             INT(11) DEFAULT NULL,
  `phone`           VARCHAR(50) DEFAULT NULL,
  `email`           VARCHAR(255) DEFAULT NULL,
  `address`         TEXT DEFAULT NULL,
  `blood_group`     ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-','Unknown') DEFAULT 'Unknown',
  `medical_history` TEXT DEFAULT NULL,
  `allergies`       TEXT DEFAULT NULL,
  `emergency_contact_name`  VARCHAR(255) DEFAULT NULL,
  `emergency_contact_phone` VARCHAR(50)  DEFAULT NULL,
  `avatar`          VARCHAR(255) DEFAULT 'default_patient.png',
  `status`          TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `patient_number` (`patient_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: rooms
-- ============================================================
CREATE TABLE IF NOT EXISTS `rooms` (
  `id`          INT(11) NOT NULL AUTO_INCREMENT,
  `room_number` VARCHAR(50) NOT NULL,
  `room_type`   ENUM('General','Private','ICU','Emergency','Operation') NOT NULL DEFAULT 'General',
  `floor`       INT(11) DEFAULT NULL,
  `capacity`    INT(11) NOT NULL DEFAULT 1,
  `daily_rate`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status`      ENUM('Available','Occupied','Maintenance') NOT NULL DEFAULT 'Available',
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `room_number` (`room_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: appointments
-- ============================================================
CREATE TABLE IF NOT EXISTS `appointments` (
  `id`               INT(11) NOT NULL AUTO_INCREMENT,
  `appointment_number` VARCHAR(50) NOT NULL,
  `patient_id`       INT(11) NOT NULL,
  `doctor_id`        INT(11) NOT NULL,
  `appointment_date` DATE NOT NULL,
  `appointment_time` TIME NOT NULL,
  `reason`           TEXT DEFAULT NULL,
  `notes`            TEXT DEFAULT NULL,
  `status`           ENUM('Pending','Confirmed','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `created_by`       INT(11) DEFAULT NULL,
  `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `appointment_number` (`appointment_number`),
  KEY `fk_appt_patient`    (`patient_id`),
  KEY `fk_appt_doctor`     (`doctor_id`),
  KEY `fk_appt_created_by` (`created_by`),
  CONSTRAINT `fk_appt_patient`    FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_appt_doctor`     FOREIGN KEY (`doctor_id`)  REFERENCES `doctors`  (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_appt_created_by` FOREIGN KEY (`created_by`) REFERENCES `users`    (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: medicines
-- ============================================================
CREATE TABLE IF NOT EXISTS `medicines` (
  `id`           INT(11) NOT NULL AUTO_INCREMENT,
  `name`         VARCHAR(255) NOT NULL,
  `generic_name` VARCHAR(255) DEFAULT NULL,
  `category`     VARCHAR(100) DEFAULT NULL,
  `unit`         VARCHAR(50)  DEFAULT 'tablet',
  `unit_price`   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `stock`        INT(11) NOT NULL DEFAULT 0,
  `description`  TEXT DEFAULT NULL,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: bills
-- ============================================================
CREATE TABLE IF NOT EXISTS `bills` (
  `id`                INT(11) NOT NULL AUTO_INCREMENT,
  `bill_number`       VARCHAR(50) NOT NULL,
  `patient_id`        INT(11) NOT NULL,
  `appointment_id`    INT(11) DEFAULT NULL,
  `consultation_fee`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `medicine_fee`      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `room_fee`          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `test_fee`          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `other_fee`         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `discount`          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `tax`               DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount`      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `paid_amount`       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `due_amount`        DECIMAL(10,2) GENERATED ALWAYS AS (`total_amount` - `paid_amount`) STORED,
  `payment_method`    ENUM('Cash','Card','Insurance','Online','Other') DEFAULT 'Cash',
  `payment_status`    ENUM('Unpaid','Partial','Paid') NOT NULL DEFAULT 'Unpaid',
  `notes`             TEXT DEFAULT NULL,
  `created_by`        INT(11) DEFAULT NULL,
  `created_at`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bill_number` (`bill_number`),
  KEY `fk_bill_patient`     (`patient_id`),
  KEY `fk_bill_appointment` (`appointment_id`),
  KEY `fk_bill_created_by`  (`created_by`),
  CONSTRAINT `fk_bill_patient`     FOREIGN KEY (`patient_id`)     REFERENCES `patients`     (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bill_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_bill_created_by`  FOREIGN KEY (`created_by`)     REFERENCES `users`        (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Default Data
-- ============================================================

-- Default settings
INSERT INTO `settings` (`hospital_name`, `hospital_email`, `hospital_phone`, `hospital_address`, `currency`)
VALUES ('City Hospital', 'info@cityhospital.com', '+1 (555) 000-0000', '123 Medical Drive, Health City, HC 10001', 'USD');

-- Default departments
INSERT INTO `departments` (`name`, `description`) VALUES
('Cardiology',      'Heart and cardiovascular system'),
('Neurology',       'Brain and nervous system'),
('Orthopedics',     'Bones, joints and muscles'),
('Pediatrics',      'Medical care for children'),
('Dermatology',     'Skin, hair and nails'),
('Ophthalmology',   'Eyes and vision'),
('General Medicine','General health and wellness'),
('Emergency',       'Emergency and trauma care'),
('Gynecology',      'Women''s health'),
('Urology',         'Urinary tract and kidneys');

-- Default admin user (password: Admin@123)
INSERT INTO `users` (`name`, `email`, `password`, `role`, `phone`)
VALUES ('System Administrator', 'admin@hospital.com',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        'admin', '+1 (555) 000-0001');

-- Sample rooms
INSERT INTO `rooms` (`room_number`, `room_type`, `floor`, `capacity`, `daily_rate`, `status`) VALUES
('101', 'General',   1, 4, 50.00,  'Available'),
('102', 'General',   1, 4, 50.00,  'Available'),
('201', 'Private',   2, 1, 150.00, 'Available'),
('202', 'Private',   2, 1, 150.00, 'Occupied'),
('301', 'ICU',       3, 1, 500.00, 'Available'),
('302', 'ICU',       3, 1, 500.00, 'Occupied'),
('401', 'Emergency', 4, 2, 200.00, 'Available'),
('501', 'Operation', 5, 1, 800.00, 'Available');
