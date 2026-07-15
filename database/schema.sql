-- ============================================================================
-- Employee Verification Portal — Database Schema
-- Engine: InnoDB (needed for foreign keys) | Charset: utf8mb4
-- Single-organization schema.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS employee_verification_portal
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE employee_verification_portal;

-- ----------------------------------------------------------------------------
-- departments
-- ----------------------------------------------------------------------------
CREATE TABLE departments (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    description   VARCHAR(255) NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_department_name (name)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- admins
-- ----------------------------------------------------------------------------
CREATE TABLE admins (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(120) NOT NULL,
    username        VARCHAR(60)  NOT NULL,
    email           VARCHAR(150) NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    role            ENUM('super_admin', 'admin', 'viewer') NOT NULL DEFAULT 'admin',
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at   TIMESTAMP NULL DEFAULT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_admin_username (username),
    UNIQUE KEY uq_admin_email (email)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- employees
-- ----------------------------------------------------------------------------
CREATE TABLE employees (
    id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id           VARCHAR(20)  NOT NULL COMMENT 'Public-facing code, e.g. EMP-0001',
    first_name            VARCHAR(80)  NOT NULL,
    last_name             VARCHAR(80)  NOT NULL,
    other_name            VARCHAR(80)  NULL,
    gender                ENUM('male', 'female', 'other') NULL,
    date_of_birth         DATE NULL,
    photo_path            VARCHAR(255) NULL COMMENT 'Relative path under /uploads/photos',
    phone_number          VARCHAR(30)  NULL,
    email                 VARCHAR(150) NULL,
    department_id         INT UNSIGNED NULL,
    position              VARCHAR(100) NULL,
    employment_type       ENUM('full_time', 'part_time', 'contract', 'intern') NOT NULL DEFAULT 'full_time',
    employment_status     ENUM('active', 'inactive', 'suspended', 'terminated') NOT NULL DEFAULT 'active',
    date_employed         DATE NULL,
    residential_address    VARCHAR(255) NULL,
    emergency_contact_name  VARCHAR(120) NULL,
    emergency_contact_phone VARCHAR(30)  NULL,
    created_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_employee_code (employee_id),
    KEY idx_employee_status (employment_status),
    KEY idx_employee_department (department_id),
    KEY idx_employee_name (last_name, first_name),

    CONSTRAINT fk_employee_department
        FOREIGN KEY (department_id) REFERENCES departments (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- verification_logs
-- ----------------------------------------------------------------------------
CREATE TABLE verification_logs (
    id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id    INT UNSIGNED NULL,
    search_term    VARCHAR(150) NOT NULL COMMENT 'Exactly what the visitor typed/scanned',
    search_method  ENUM('employee_id', 'qr_code', 'email', 'phone') NOT NULL DEFAULT 'employee_id',
    result         ENUM('found', 'not_found') NOT NULL,
    ip_address     VARCHAR(45) NULL,
    user_agent     VARCHAR(255) NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    KEY idx_verification_employee (employee_id),
    KEY idx_verification_created (created_at),

    CONSTRAINT fk_verification_employee
        FOREIGN KEY (employee_id) REFERENCES employees (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- login_logs
-- ----------------------------------------------------------------------------
CREATE TABLE login_logs (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id     INT UNSIGNED NULL,
    username_tried VARCHAR(60) NOT NULL,
    status       ENUM('success', 'failed') NOT NULL,
    ip_address   VARCHAR(45) NULL,
    user_agent   VARCHAR(255) NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    KEY idx_login_admin (admin_id),
    KEY idx_login_created (created_at),

    CONSTRAINT fk_login_admin
        FOREIGN KEY (admin_id) REFERENCES admins (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- settings
-- ----------------------------------------------------------------------------
CREATE TABLE settings (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key   VARCHAR(80)  NOT NULL,
    setting_value TEXT NULL,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_setting_key (setting_key)
) ENGINE=InnoDB;
