-- 0006_create_lecturer_preferences_table.sql
-- Preferensi Dosen opsional untuk soft constraint S1 dan S2 (FR-006, S1, S2)

CREATE TABLE lecturer_preferences (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lecturer_id BIGINT UNSIGNED NOT NULL,
  preference_type ENUM('time', 'room') NOT NULL,
  timeslot_id BIGINT UNSIGNED NULL DEFAULT NULL,
  room_id BIGINT UNSIGNED NULL DEFAULT NULL,
  room_type_id BIGINT UNSIGNED NULL DEFAULT NULL,
  notes VARCHAR(255) NULL DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_lecturer_prefs_lecturer_type (lecturer_id, preference_type),
  KEY idx_lecturer_prefs_timeslot_id (timeslot_id),
  KEY idx_lecturer_prefs_room_id (room_id),
  KEY idx_lecturer_prefs_room_type_id (room_type_id),
  CONSTRAINT fk_lecturer_prefs_lecturer_id
    FOREIGN KEY (lecturer_id) REFERENCES lecturers (id)
    ON DELETE CASCADE,
  CONSTRAINT fk_lecturer_prefs_timeslot_id
    FOREIGN KEY (timeslot_id) REFERENCES timeslots (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_lecturer_prefs_room_id
    FOREIGN KEY (room_id) REFERENCES rooms (id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_lecturer_prefs_room_type_id
    FOREIGN KEY (room_type_id) REFERENCES room_types (id)
    ON DELETE RESTRICT,
  CONSTRAINT chk_lecturer_prefs_target
    CHECK (
      (preference_type = 'time' AND timeslot_id IS NOT NULL AND room_id IS NULL AND room_type_id IS NULL)
      OR
      (preference_type = 'room' AND timeslot_id IS NULL AND (room_id IS NOT NULL OR room_type_id IS NOT NULL))
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
