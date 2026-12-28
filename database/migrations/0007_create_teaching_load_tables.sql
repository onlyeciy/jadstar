-- 0007_create_teaching_load_tables.sql
-- Pola Sesi, header pengajuan, Grup Tandem, dan baris Teaching Load (FR-009 s.d. FR-016, H1-H11)

CREATE TABLE session_patterns (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(20) NOT NULL,
  label VARCHAR(60) NOT NULL,
  credits TINYINT UNSIGNED NOT NULL,
  meetings_per_week TINYINT UNSIGNED NOT NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_session_patterns_code (code),
  CONSTRAINT chk_session_patterns_credits
    CHECK (credits BETWEEN 1 AND 6),
  CONSTRAINT chk_session_patterns_meetings
    CHECK (meetings_per_week BETWEEN 1 AND 3),
  CONSTRAINT chk_session_patterns_dur
    CHECK (duration_minutes IN (60, 90, 120, 150))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE teaching_load_submissions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  faculty_id BIGINT UNSIGNED NOT NULL,
  semester_id BIGINT UNSIGNED NOT NULL,
  status ENUM('draft', 'submitted', 'verified') NOT NULL DEFAULT 'draft',
  submitted_by BIGINT UNSIGNED NULL DEFAULT NULL,
  submitted_at DATETIME NULL DEFAULT NULL,
  verified_by BIGINT UNSIGNED NULL DEFAULT NULL,
  verified_at DATETIME NULL DEFAULT NULL,
  revision_note TEXT NULL DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tl_submissions_fac_sem (faculty_id, semester_id),
  KEY idx_tl_submissions_sem_status (semester_id, status),
  KEY idx_tl_submissions_submitted_by (submitted_by),
  KEY idx_tl_submissions_verified_by (verified_by),
  CONSTRAINT fk_tl_submissions_faculty_id
    FOREIGN KEY (faculty_id) REFERENCES faculties (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_tl_submissions_semester_id
    FOREIGN KEY (semester_id) REFERENCES semesters (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_tl_submissions_submitted_by
    FOREIGN KEY (submitted_by) REFERENCES users (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_tl_submissions_verified_by
    FOREIGN KEY (verified_by) REFERENCES users (id)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tandem_groups (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  semester_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(120) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tandem_groups_sem_code (semester_id, code),
  CONSTRAINT fk_tandem_groups_semester_id
    FOREIGN KEY (semester_id) REFERENCES semesters (id)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE teaching_loads (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  submission_id BIGINT UNSIGNED NOT NULL,
  semester_id BIGINT UNSIGNED NOT NULL,
  faculty_id BIGINT UNSIGNED NOT NULL,
  curriculum_id BIGINT UNSIGNED NOT NULL,
  study_program_id BIGINT UNSIGNED NOT NULL,
  course_id BIGINT UNSIGNED NOT NULL,
  lecturer_id BIGINT UNSIGNED NOT NULL,
  tandem_group_id BIGINT UNSIGNED NULL DEFAULT NULL,
  parallel_class VARCHAR(10) NOT NULL DEFAULT 'A',
  credits DECIMAL(4,2) NOT NULL,
  load_value DECIMAL(4,2) NOT NULL,
  estimasi_peserta SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  room_type_id BIGINT UNSIGNED NULL DEFAULT NULL,
  session_pattern_id BIGINT UNSIGNED NULL DEFAULT NULL,
  perlu_dijadwalkan TINYINT(1) NOT NULL DEFAULT 1,
  notes VARCHAR(255) NULL DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tl_sem_course_parallel (semester_id, course_id, parallel_class),
  KEY idx_tl_submission_id (submission_id),
  KEY idx_tl_faculty_id (faculty_id),
  KEY idx_tl_curriculum_id (curriculum_id),
  KEY idx_tl_study_program_id (study_program_id),
  KEY idx_tl_course_id (course_id),
  KEY idx_tl_sem_lecturer (semester_id, lecturer_id),
  KEY idx_tl_sem_sched (semester_id, perlu_dijadwalkan),
  KEY idx_tl_tandem_group_id (tandem_group_id),
  KEY idx_tl_room_type_id (room_type_id),
  KEY idx_tl_session_pattern_id (session_pattern_id),
  CONSTRAINT fk_tl_submission_id
    FOREIGN KEY (submission_id) REFERENCES teaching_load_submissions (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_tl_semester_id
    FOREIGN KEY (semester_id) REFERENCES semesters (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_tl_faculty_id
    FOREIGN KEY (faculty_id) REFERENCES faculties (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_tl_curriculum_id
    FOREIGN KEY (curriculum_id) REFERENCES curricula (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_tl_study_program_id
    FOREIGN KEY (study_program_id) REFERENCES study_programs (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_tl_course_id
    FOREIGN KEY (course_id) REFERENCES courses (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_tl_lecturer_id
    FOREIGN KEY (lecturer_id) REFERENCES lecturers (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_tl_tandem_group_id
    FOREIGN KEY (tandem_group_id) REFERENCES tandem_groups (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_tl_room_type_id
    FOREIGN KEY (room_type_id) REFERENCES room_types (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_tl_session_pattern_id
    FOREIGN KEY (session_pattern_id) REFERENCES session_patterns (id)
    ON DELETE RESTRICT,
  CONSTRAINT chk_tl_credits
    CHECK (credits > 0),
  CONSTRAINT chk_tl_load_value
    CHECK (load_value >= 0),
  CONSTRAINT chk_tl_regular_attrs
    CHECK ((perlu_dijadwalkan = 0) OR (room_type_id IS NOT NULL AND session_pattern_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
