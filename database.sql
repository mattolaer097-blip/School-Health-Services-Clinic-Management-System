CREATE DATABASE IF NOT EXISTS school_clinic_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE school_clinic_db;

CREATE TABLE IF NOT EXISTS users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(100) NOT NULL,
 email VARCHAR(150) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 role ENUM('Super Admin','Admin','Regular User') NOT NULL DEFAULT 'Regular User',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS clinic_visits (
 visit_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 student_id VARCHAR(30) NOT NULL,
 student_name VARCHAR(120) NOT NULL,
 grade_section VARCHAR(80) NOT NULL,
 visit_date DATE NOT NULL,
 visit_time TIME NOT NULL,
 symptoms VARCHAR(255) NOT NULL,
 treatment TEXT NULL,
 status ENUM('For Follow-up','Resolved','Referred') NOT NULL DEFAULT 'Resolved',
 notes TEXT NULL,
 created_by INT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_visit_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
 INDEX idx_student (student_id),
 INDEX idx_visit_date (visit_date),
 INDEX idx_student_name (student_name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_logs (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NULL,
 action VARCHAR(80) NOT NULL,
 details VARCHAR(255) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Import this SQL into an empty school_clinic_db. Then run setup.php once.
