-- 0008_create_constraint_and_preflight_tables.sql
-- Konfigurasi constraint/parameter GA dan audit Override Beban Mengajar (FR-017, FR-019)

CREATE TABLE constraint_configs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(80) NOT NULL,
  hard_weight DECIMAL(6,2) NOT NULL DEFAULT 10.00,
  s1_weight DECIMAL(5,4) NOT NULL DEFAULT 0.2000,
  s2_weight DECIMAL(5,4) NOT NULL DEFAULT 0.2500,
  s3_weight DECIMAL(5,4) NOT NULL DEFAULT 0.2000,
  s4_weight DECIMAL(5,4) NOT NULL DEFAULT 0.1500,
  s5_weight DECIMAL(5,4) NOT NULL DEFAULT 0.2000,
  warning_threshold DECIMAL(5,4) NOT NULL DEFAULT 0.3000,
  population_size SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  crossover_rate DECIMAL(4,3) NOT NULL DEFAULT 0.800,
  mutation_rate DECIMAL(4,3) NOT NULL DEFAULT 0.050,
  tournament_size TINYINT UNSIGNED NOT NULL DEFAULT 2,
  max_repair_iterations TINYINT UNSIGNED NOT NULL DEFAULT 10,
  stagnation_limit SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  max_generations SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_constraint_configs_name (name),
  CONSTRAINT chk_cc_weights_pos
    CHECK (hard_weight > 0 AND warning_threshold >= 0 AND warning_threshold <= 1),
  CONSTRAINT chk_cc_rates
    CHECK (crossover_rate BETWEEN 0 AND 1 AND mutation_rate BETWEEN 0 AND 1),
  CONSTRAINT chk_cc_ga_params
    CHECK (population_size >= 2 AND tournament_size >= 2 AND max_generations >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE preflight_overrides (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  semester_id BIGINT UNSIGNED NOT NULL,
  lecturer_id BIGINT UNSIGNED NOT NULL,
  constraint_code VARCHAR(8) NOT NULL DEFAULT 'H11',
  actual_load DECIMAL(5,2) NOT NULL,
  effective_max_load DECIMAL(5,2) NOT NULL,
  reason TEXT NOT NULL,
  overridden_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_preflight_ov_sem_lect (semester_id, lecturer_id),
  KEY idx_preflight_ov_lecturer_id (lecturer_id),
  KEY idx_preflight_ov_user_id (overridden_by),
  CONSTRAINT fk_preflight_ov_semester_id
    FOREIGN KEY (semester_id) REFERENCES semesters (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_preflight_ov_lecturer_id
    FOREIGN KEY (lecturer_id) REFERENCES lecturers (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_preflight_ov_user_id
    FOREIGN KEY (overridden_by) REFERENCES users (id)
    ON DELETE RESTRICT,
  CONSTRAINT chk_preflight_ov_code
    CHECK (constraint_code = 'H11')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
