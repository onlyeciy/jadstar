-- 0004_create_lecturer_tables.sql
-- Kategori baku Ket. Dosen dan data dosen (FR-005, FR-013, H4, H11)

CREATE TABLE lecturer_categories (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(30) NOT NULL,
  name VARCHAR(60) NOT NULL,
  max_load_default DECIMAL(4,2) NOT NULL,
  description VARCHAR(255) NULL DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_lecturer_categories_code (code),
  CONSTRAINT chk_lecturer_categories_max_load
    CHECK (max_load_default > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lecturers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(30) NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  lecturer_category_id BIGINT UNSIGNED NOT NULL,
  home_faculty_id BIGINT UNSIGNED NULL DEFAULT NULL,
  max_load_override DECIMAL(4,2) NULL DEFAULT NULL,
  catatan_load VARCHAR(255) NULL DEFAULT NULL,
  is_placeholder TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_lecturers_code (code),
  KEY idx_lecturers_category_id (lecturer_category_id),
  KEY idx_lecturers_home_faculty_id (home_faculty_id),
  KEY idx_lecturers_placeholder_active (is_placeholder, is_active),
  CONSTRAINT fk_lecturers_category_id
    FOREIGN KEY (lecturer_category_id) REFERENCES lecturer_categories (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_lecturers_home_faculty_id
    FOREIGN KEY (home_faculty_id) REFERENCES faculties (id)
    ON DELETE RESTRICT,
  CONSTRAINT chk_lecturers_max_load_override
    CHECK ((max_load_override IS NULL) OR (max_load_override > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
