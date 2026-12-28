-- 0009_create_ga_and_schedule_tables.sql
-- Antrean job GA asinkron, hasil jadwal, item sesi terjadwal, dan rincian konflik (FR-020 s.d. FR-028)
-- Catatan: FK ga_jobs.base_schedule_id -> schedules.id ditambahkan pada 0010 untuk memutus siklus FK.

CREATE TABLE ga_jobs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  semester_id BIGINT UNSIGNED NOT NULL,
  constraint_config_id BIGINT UNSIGNED NOT NULL,
  base_schedule_id BIGINT UNSIGNED NULL DEFAULT NULL,
  triggered_by BIGINT UNSIGNED NOT NULL,
  status ENUM('queued', 'running', 'completed', 'failed', 'cancelled') NOT NULL DEFAULT 'queued',
  seed INT UNSIGNED NOT NULL,
  params_json JSON NOT NULL,
  current_generation SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  max_generations SMALLINT UNSIGNED NOT NULL,
  best_fitness DECIMAL(12,8) NULL DEFAULT NULL,
  avg_fitness DECIMAL(12,8) NULL DEFAULT NULL,
  hard_violations INT UNSIGNED NULL DEFAULT NULL,
  soft_penalty DECIMAL(10,6) NULL DEFAULT NULL,
  worker_pid INT UNSIGNED NULL DEFAULT NULL,
  heartbeat_at DATETIME NULL DEFAULT NULL,
  started_at DATETIME NULL DEFAULT NULL,
  finished_at DATETIME NULL DEFAULT NULL,
  error_message TEXT NULL DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ga_jobs_sem_status (semester_id, status),
  KEY idx_ga_jobs_status_heartbeat (status, heartbeat_at),
  KEY idx_ga_jobs_config_id (constraint_config_id),
  KEY idx_ga_jobs_base_schedule_id (base_schedule_id),
  KEY idx_ga_jobs_triggered_by (triggered_by),
  CONSTRAINT fk_ga_jobs_semester_id
    FOREIGN KEY (semester_id) REFERENCES semesters (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_ga_jobs_config_id
    FOREIGN KEY (constraint_config_id) REFERENCES constraint_configs (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_ga_jobs_triggered_by
    FOREIGN KEY (triggered_by) REFERENCES users (id)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE schedules (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  semester_id BIGINT UNSIGNED NOT NULL,
  ga_job_id BIGINT UNSIGNED NULL DEFAULT NULL,
  name VARCHAR(120) NOT NULL,
  status ENUM('feasible', 'feasible_with_warnings', 'not_feasible') NOT NULL,
  publication_status ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
  hard_violations INT UNSIGNED NOT NULL DEFAULT 0,
  soft_penalty DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
  s1_penalty DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
  s2_penalty DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
  s3_penalty DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
  s4_penalty DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
  s5_penalty DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
  fitness DECIMAL(12,8) NOT NULL DEFAULT 0.00000000,
  published_by BIGINT UNSIGNED NULL DEFAULT NULL,
  published_at DATETIME NULL DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_schedules_ga_job_id (ga_job_id),
  KEY idx_schedules_sem_pub (semester_id, publication_status, status),
  KEY idx_schedules_published_by (published_by),
  CONSTRAINT fk_schedules_semester_id
    FOREIGN KEY (semester_id) REFERENCES semesters (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_schedules_ga_job_id
    FOREIGN KEY (ga_job_id) REFERENCES ga_jobs (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_schedules_published_by
    FOREIGN KEY (published_by) REFERENCES users (id)
    ON DELETE RESTRICT,
  CONSTRAINT chk_schedules_publish_gate
    CHECK (
      (publication_status <> 'published')
      OR (status IN ('feasible', 'feasible_with_warnings') AND hard_violations = 0)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE schedule_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  schedule_id BIGINT UNSIGNED NOT NULL,
  teaching_load_id BIGINT UNSIGNED NOT NULL,
  session_number TINYINT UNSIGNED NOT NULL DEFAULT 1,
  room_id BIGINT UNSIGNED NOT NULL,
  timeslot_id BIGINT UNSIGNED NOT NULL,
  is_locked TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sched_items_session (schedule_id, teaching_load_id, session_number),
  KEY idx_sched_items_room_slot (schedule_id, room_id, timeslot_id),
  KEY idx_sched_items_tl (schedule_id, teaching_load_id),
  KEY idx_sched_items_slot (schedule_id, timeslot_id),
  KEY idx_sched_items_room_id (room_id),
  KEY idx_sched_items_timeslot_id (timeslot_id),
  CONSTRAINT fk_sched_items_schedule_id
    FOREIGN KEY (schedule_id) REFERENCES schedules (id)
    ON DELETE CASCADE,
  CONSTRAINT fk_sched_items_tl_id
    FOREIGN KEY (teaching_load_id) REFERENCES teaching_loads (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_sched_items_room_id
    FOREIGN KEY (room_id) REFERENCES rooms (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_sched_items_timeslot_id
    FOREIGN KEY (timeslot_id) REFERENCES timeslots (id)
    ON DELETE RESTRICT,
  CONSTRAINT chk_sched_items_session_num
    CHECK (session_number BETWEEN 1 AND 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE schedule_conflicts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  schedule_id BIGINT UNSIGNED NOT NULL,
  constraint_code VARCHAR(8) NOT NULL,
  severity ENUM('hard', 'soft') NOT NULL DEFAULT 'hard',
  teaching_load_id BIGINT UNSIGNED NULL DEFAULT NULL,
  related_teaching_load_id BIGINT UNSIGNED NULL DEFAULT NULL,
  lecturer_id BIGINT UNSIGNED NULL DEFAULT NULL,
  room_id BIGINT UNSIGNED NULL DEFAULT NULL,
  timeslot_id BIGINT UNSIGNED NULL DEFAULT NULL,
  description VARCHAR(500) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sched_conflicts_sched_code (schedule_id, severity, constraint_code),
  KEY idx_sched_conflicts_tl_id (teaching_load_id),
  KEY idx_sched_conflicts_rel_tl_id (related_teaching_load_id),
  KEY idx_sched_conflicts_lecturer_id (lecturer_id),
  KEY idx_sched_conflicts_room_id (room_id),
  KEY idx_sched_conflicts_timeslot_id (timeslot_id),
  CONSTRAINT fk_sched_conflicts_schedule_id
    FOREIGN KEY (schedule_id) REFERENCES schedules (id)
    ON DELETE CASCADE,
  CONSTRAINT fk_sched_conflicts_tl_id
    FOREIGN KEY (teaching_load_id) REFERENCES teaching_loads (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_sched_conflicts_rel_tl_id
    FOREIGN KEY (related_teaching_load_id) REFERENCES teaching_loads (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_sched_conflicts_lecturer_id
    FOREIGN KEY (lecturer_id) REFERENCES lecturers (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_sched_conflicts_room_id
    FOREIGN KEY (room_id) REFERENCES rooms (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_sched_conflicts_timeslot_id
    FOREIGN KEY (timeslot_id) REFERENCES timeslots (id)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
