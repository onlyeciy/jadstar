-- 0002_create_users_table.sql
-- Akun pengguna untuk ketiga peran sistem (FR-001, FR-002, FR-003)

CREATE TABLE users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(254) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin', 'academic_operator', 'faculty_manager') NOT NULL,
  faculty_id BIGINT UNSIGNED NULL DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role_active (role, is_active),
  KEY idx_users_faculty_id (faculty_id),
  CONSTRAINT fk_users_faculty_id
    FOREIGN KEY (faculty_id) REFERENCES faculties (id)
    ON DELETE RESTRICT,
  CONSTRAINT chk_users_faculty_role
    CHECK ((role <> 'faculty_manager') OR (faculty_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
