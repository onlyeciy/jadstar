-- 0005_create_room_and_timeslot_tables.sql
-- Master jenis ruangan, ruangan, slot waktu resmi, dan blokir ruangan (FR-007, FR-008, H5-H10)

CREATE TABLE room_types (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(30) NOT NULL,
  name VARCHAR(80) NOT NULL,
  description VARCHAR(255) NULL DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_room_types_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rooms (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_type_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(120) NOT NULL,
  building VARCHAR(80) NULL DEFAULT NULL,
  capacity SMALLINT UNSIGNED NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rooms_code (code),
  KEY idx_rooms_type_cap_active (room_type_id, is_active, capacity),
  CONSTRAINT fk_rooms_room_type_id
    FOREIGN KEY (room_type_id) REFERENCES room_types (id)
    ON DELETE RESTRICT,
  CONSTRAINT chk_rooms_capacity
    CHECK (capacity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE timeslots (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(30) NOT NULL,
  day_of_week TINYINT UNSIGNED NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  prep_minutes TINYINT UNSIGNED NOT NULL DEFAULT 10,
  duration_minutes SMALLINT UNSIGNED NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_timeslots_code (code),
  UNIQUE KEY uq_timeslots_day_start_dur (day_of_week, start_time, duration_minutes),
  KEY idx_timeslots_dur_active_day (duration_minutes, is_active, day_of_week, start_time),
  CONSTRAINT chk_timeslots_day
    CHECK (day_of_week BETWEEN 1 AND 7),
  CONSTRAINT chk_timeslots_time
    CHECK (end_time > start_time),
  CONSTRAINT chk_timeslots_duration
    CHECK (duration_minutes IN (60, 90, 120, 150))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE room_blocks (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_id BIGINT UNSIGNED NOT NULL,
  timeslot_id BIGINT UNSIGNED NOT NULL,
  semester_id BIGINT UNSIGNED NULL DEFAULT NULL,
  reason VARCHAR(255) NULL DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_room_blocks_lookup (semester_id, room_id, timeslot_id),
  KEY idx_room_blocks_room_id (room_id),
  KEY idx_room_blocks_timeslot_id (timeslot_id),
  CONSTRAINT fk_room_blocks_room_id
    FOREIGN KEY (room_id) REFERENCES rooms (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_room_blocks_timeslot_id
    FOREIGN KEY (timeslot_id) REFERENCES timeslots (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_room_blocks_semester_id
    FOREIGN KEY (semester_id) REFERENCES semesters (id)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
