-- =============================================
-- قاعدة بيانات نظام التعليم
-- =============================================

SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS school_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE school_system;

-- 1. جدول الولايات
CREATE TABLE IF NOT EXISTS states (
    state_id INT AUTO_INCREMENT PRIMARY KEY,
    state_name VARCHAR(100) NOT NULL,
    lng DECIMAL(10,7) NULL,
    lat DECIMAL(9,7) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. جدول المحليات
CREATE TABLE IF NOT EXISTS localities (
    locality_id INT AUTO_INCREMENT PRIMARY KEY,
    state_id INT NOT NULL,
    locality_name VARCHAR(100) NOT NULL,
    lng DECIMAL(10,7) NULL,
    lat DECIMAL(9,7) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (state_id) REFERENCES states(state_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. جدول الوحدات الإدارية
CREATE TABLE IF NOT EXISTS admin_units (
    unit_id INT AUTO_INCREMENT PRIMARY KEY,
    state_id INT NOT NULL,
    locality_id INT NOT NULL,
    unit_name VARCHAR(100) NOT NULL,
    lng DECIMAL(10,7) NULL,
    lat DECIMAL(9,7) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (state_id) REFERENCES states(state_id) ON DELETE CASCADE,
    FOREIGN KEY (locality_id) REFERENCES localities(locality_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. جدول الأحياء
CREATE TABLE IF NOT EXISTS neighborhoods (
    neighborhood_id INT AUTO_INCREMENT PRIMARY KEY,
    state_id INT NOT NULL,
    locality_id INT NOT NULL,
    unit_id INT NOT NULL,
    neighborhood_name VARCHAR(100) NOT NULL,
    lng DECIMAL(10,7) NULL,
    lat DECIMAL(9,7) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (state_id) REFERENCES states(state_id) ON DELETE CASCADE,
    FOREIGN KEY (locality_id) REFERENCES localities(locality_id) ON DELETE CASCADE,
    FOREIGN KEY (unit_id) REFERENCES admin_units(unit_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. جدول المربعات
CREATE TABLE IF NOT EXISTS blocks (
    block_id INT AUTO_INCREMENT PRIMARY KEY,
    state_id INT NOT NULL,
    locality_id INT NOT NULL,
    unit_id INT NOT NULL,
    neighborhood_id INT NOT NULL,
    block_name VARCHAR(100) NOT NULL,
    lng DECIMAL(10,7) NULL,
    lat DECIMAL(9,7) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (state_id) REFERENCES states(state_id) ON DELETE CASCADE,
    FOREIGN KEY (locality_id) REFERENCES localities(locality_id) ON DELETE CASCADE,
    FOREIGN KEY (unit_id) REFERENCES admin_units(unit_id) ON DELETE CASCADE,
    FOREIGN KEY (neighborhood_id) REFERENCES neighborhoods(neighborhood_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. جدول الشوارع
CREATE TABLE IF NOT EXISTS streets (
    street_id INT AUTO_INCREMENT PRIMARY KEY,
    state_id INT NOT NULL,
    locality_id INT NOT NULL,
    unit_id INT NOT NULL,
    neighborhood_id INT NOT NULL,
    block_id INT NOT NULL,
    street_name VARCHAR(150) NOT NULL,
    lng DECIMAL(10,7) NULL,
    lat DECIMAL(9,7) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (state_id) REFERENCES states(state_id) ON DELETE CASCADE,
    FOREIGN KEY (locality_id) REFERENCES localities(locality_id) ON DELETE CASCADE,
    FOREIGN KEY (unit_id) REFERENCES admin_units(unit_id) ON DELETE CASCADE,
    FOREIGN KEY (neighborhood_id) REFERENCES neighborhoods(neighborhood_id) ON DELETE CASCADE,
    FOREIGN KEY (block_id) REFERENCES blocks(block_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. جدول المدارس
CREATE TABLE IF NOT EXISTS schools (
    school_id INT AUTO_INCREMENT PRIMARY KEY,
    school_name VARCHAR(150) NOT NULL,
    state_id INT NOT NULL,
    locality_id INT NOT NULL,
    unit_id INT NOT NULL,
    neighborhood_id INT,
    block_id INT,
    street VARCHAR(150),
    street_id INT NULL,
    school_type VARCHAR(20) NULL,
    track VARCHAR(20) NULL,
    affiliation VARCHAR(20) NULL,
    classrooms SMALLINT UNSIGNED NULL,
    capacity SMALLINT UNSIGNED NULL,
    phone VARCHAR(20) NULL,
    has_science_lab TINYINT(1) NOT NULL DEFAULT 0,
    has_computer_lab TINYINT(1) NOT NULL DEFAULT 0,
    has_library TINYINT(1) NOT NULL DEFAULT 0,
    has_electricity TINYINT(1) NOT NULL DEFAULT 0,
    has_water TINYINT(1) NOT NULL DEFAULT 0,
    lng DECIMAL(10,7) NULL,
    lat DECIMAL(9,7) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (state_id) REFERENCES states(state_id),
    FOREIGN KEY (locality_id) REFERENCES localities(locality_id),
    FOREIGN KEY (unit_id) REFERENCES admin_units(unit_id),
    FOREIGN KEY (neighborhood_id) REFERENCES neighborhoods(neighborhood_id),
    FOREIGN KEY (block_id) REFERENCES blocks(block_id),
    FOREIGN KEY (street_id) REFERENCES streets(street_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. جدول المعلمين
CREATE TABLE IF NOT EXISTS teachers (
    teacher_id INT AUTO_INCREMENT PRIMARY KEY,
    employee_no VARCHAR(20) NULL,
    teacher_name VARCHAR(150) NOT NULL,
    gender VARCHAR(10) NULL,
    qualification VARCHAR(50) NULL,
    specialization VARCHAR(100),
    job_grade VARCHAR(50),
    appointment_date DATE,
    state_id INT NULL,
    locality_id INT NULL,
    unit_id INT NULL,
    neighborhood_id INT,
    block_id INT,
    street VARCHAR(150),
    street_id INT NULL,
    school_id INT,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (state_id) REFERENCES states(state_id),
    FOREIGN KEY (locality_id) REFERENCES localities(locality_id),
    FOREIGN KEY (unit_id) REFERENCES admin_units(unit_id),
    FOREIGN KEY (neighborhood_id) REFERENCES neighborhoods(neighborhood_id),
    FOREIGN KEY (block_id) REFERENCES blocks(block_id),
    FOREIGN KEY (school_id) REFERENCES schools(school_id),
    FOREIGN KEY (street_id) REFERENCES streets(street_id),
    UNIQUE KEY uq_employee_no (employee_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. جدول الطلاب
CREATE TABLE IF NOT EXISTS students (
    student_id INT AUTO_INCREMENT PRIMARY KEY,
    student_name VARCHAR(150) NOT NULL,
    class VARCHAR(50),
    specialization VARCHAR(100),
    phone VARCHAR(20),
    state_id INT NOT NULL,
    locality_id INT NOT NULL,
    unit_id INT NOT NULL,
    neighborhood_id INT,
    block_id INT,
    street VARCHAR(150),
    school_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (state_id) REFERENCES states(state_id),
    FOREIGN KEY (locality_id) REFERENCES localities(locality_id),
    FOREIGN KEY (unit_id) REFERENCES admin_units(unit_id),
    FOREIGN KEY (neighborhood_id) REFERENCES neighborhoods(neighborhood_id),
    FOREIGN KEY (block_id) REFERENCES blocks(block_id),
    FOREIGN KEY (school_id) REFERENCES schools(school_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- بيانات تجريبية
INSERT INTO states (state_name) VALUES ('الخرطوم'), ('الجزيرة'), ('النيل الأبيض');
INSERT INTO localities (state_id, locality_name) VALUES (1,'محلية كرري'), (1,'محلية أم درمان'), (2,'محلية ود مدني');
INSERT INTO admin_units (state_id, locality_id, unit_name) VALUES (1,1,'وحدة شمال كرري'), (1,2,'وحدة جنوب أم درمان'), (2,3,'وحدة شمال الجزيرة');
