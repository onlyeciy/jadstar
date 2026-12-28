-- 0003_create_academic_master_tables.sql
-- Master program studi, semester, kurikulum, dan mata kuliah (FR-004, FR-009, H1, H2)

CREATE TABLE study_programs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  faculty_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(20) NOT NULL,
  name VARCHAR(120) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_study_programs_code (code),
  KEY idx_study_programs_faculty_id (faculty_id),
  CONSTRAINT fk_study_programs_faculty_id
    FOREIGN KEY (faculty_id) REFERENCES faculties (id)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE semesters (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(30) NOT NULL,
  name VARCHAR(100) NOT NULL,
  term_type ENUM('odd', 'even', 'summer') NOT NULL,
  academic_year VARCHAR(9) NOT NULL,
  start_date DATE NULL DEFAULT NULL,
  end_date DATE NULL DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_semesters_code (code),
  KEY idx_semesters_active_term (is_active, term_type),
  CONSTRAINT chk_semesters_dates
    CHECK ((start_date IS NULL) OR (end_date IS NULL) OR (end_date >= start_date))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE curricula (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  study_program_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(120) NOT NULL,
  effective_year SMALLINT UNSIGNED NULL DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_curricula_code (code),
  KEY idx_curricula_study_program_id (study_program_id),
  CONSTRAINT fk_curricula_study_program_id
    FOREIGN KEY (study_program_id) REFERENCES study_programs (id)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE courses (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  curriculum_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(30) NOT NULL,
  name VARCHAR(160) NOT NULL,
  credits DECIMAL(4,2) NOT NULL,
  semester_level SMALLINT UNSIGNED NULL DEFAULT NULL,
  offered_term ENUM('all', 'odd', 'even', 'summer') NOT NULL DEFAULT 'all',
  is_non_regular TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_courses_curriculum_code (curriculum_id, code),
  KEY idx_courses_curr_term_active (curriculum_id, offered_term, is_active),
  CONSTRAINT fk_courses_curriculum_id
    FOREIGN KEY (curriculum_id) REFERENCES curricula (id)
    ON DELETE RESTRICT,
  CONSTRAINT chk_courses_credits
    CHECK (credits > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
