# Desain Database: JADSTAR

Status: approved
Target: MySQL 8.0 / MariaDB 10.11 (InnoDB, utf8mb4, utf8mb4_unicode_ci) · Akses: PDO (native prepares)

> Dokumen ini merupakan sumber rancangan skema logis dan fisik sebelum pembuatan migrasi SQL (`database/migrations/`) dan seeder PDO (`database/seeders/`). Seluruh nama tabel dan kolom menggunakan `snake_case` sesuai [PHP_STANDART.md](../standarts/PHP_STANDART.md), dan istilah domain mengikuti [GLOSSARY.md](../GLOSSARY.md).

---

## 1. Ruang Lingkup dan Asumsi

### Kebutuhan yang Dilayani
Skema ini melayani seluruh kebutuhan fungsional pada [SPEC.md](../SPEC.md) dan arsitektur modul pada [ARCHITECTURE.md](../ARCHITECTURE.md):

| Modul | Cakupan FR | Tabel Terkait |
| --- | --- | --- |
| **Auth** | FR-001, FR-003 | `users` |
| **Users** | FR-002 | `users` |
| **MasterData** | FR-004 s.d. FR-008 | `faculties`, `study_programs`, `semesters`, `curricula`, `courses`, `lecturer_categories`, `lecturers`, `lecturer_preferences`, `room_types`, `rooms`, `room_blocks`, `timeslots` |
| **TeachingLoad** | FR-009 s.d. FR-016 | `session_patterns`, `teaching_load_submissions`, `tandem_groups`, `teaching_loads` |
| **ConstraintConfig** | FR-017 | `constraint_configs` |
| **Preflight** | FR-018, FR-019 | `preflight_overrides` |
| **Scheduling** | FR-020 s.d. FR-027 | `ga_jobs`, `schedules`, `schedule_items`, `schedule_conflicts` |
| **Export** | FR-028 | Membaca `schedules`, `schedule_items`, `teaching_loads`, `courses`, `lecturers`, `rooms`, `timeslots` (tanpa tabel tambahan) |

**Di luar cakupan skema:** jadwal UTS/UAS, KRS & deteksi bentrok mahasiswa individual, integrasi langsung/API ke **SIU (Sistem Informasi Unklab)**, tabel staging impor Excel, dan alur persetujuan eksternal Warek I / Komite Akademik ([ADR-0001](../adr/0001-excel-bridge-instead-of-siu-integration.md)).

### Asumsi
- **A1 (Periode semester vs level semester kurikulum):** `semesters` merepresentasikan periode akademik aktif (mis. Ganjil 2026/2027, Genap 2026/2027, Summer 2027) untuk constraint H2, sedangkan `courses.semester_level` (`SMALLINT UNSIGNED NULL`, nilai `0–9+` atau kosong) merepresentasikan posisi mata kuliah di kurikulum. *Dampak jika salah:* jika satu mata kuliah dapat ditawarkan di lebih dari satu periode tanpa pembedaan atribut `term_type`, perlu tabel pivot `course_offerings`.
- **A2 (Satu dosen pengampu utama per baris Teaching Load):** setiap baris `teaching_loads` memiliki tepat satu `lecturer_id` (termasuk **Dosen Placeholder** saat pengampu definitif belum ditetapkan). *Dampak jika salah:* jika di kemudian hari ada *team teaching* (banyak dosen pada satu kelas paralel), perlu tabel pivot `teaching_load_lecturers`.
- **A3 (Rentang hari resmi perkuliahan):** `timeslots.day_of_week` memakai konvensi ISO (`1` = Senin s.d. `7` = Minggu) agar fleksibel bila kelak ada jadwal Jumat sore/Sabtu/Minggu. *Dampak jika salah:* rendah, karena dibatasi `CHECK (day_of_week BETWEEN 1 AND 7)`.
- **A4 (Tipe kolom `JSON` pada MySQL 8.0 & MariaDB 10.11):** MariaDB 10.11 memperlakukan `JSON` sebagai alias `LONGTEXT` dengan validasi JSON. Kolom `ga_jobs.params_json` disimpan sebagai `JSON` untuk kompatibilitas keduanya; seluruh operasi baca/tulis dilakukan melalui `json_encode`/`json_decode` di PHP (tanpa fungsi JSON spesifik MySQL 8.0 seperti `JSON_TABLE`).
- **A5 (Satuan beban mengajar / SKS):** `courses.credits` dan `teaching_loads.load_value` menggunakan `DECIMAL(4,2)` karena data FILKOM memuat beban pecahan seperti `Research Project I/II` (`1.50`).

---

## 2. Relasi

```mermaid
erDiagram
    FACULTIES ||--o{ USERS : scopes
    FACULTIES ||--o{ STUDY_PROGRAMS : contains
    FACULTIES ||--o{ TEACHING_LOAD_SUBMISSIONS : owns
    FACULTIES ||--o{ TEACHING_LOADS : owns
    STUDY_PROGRAMS ||--o{ CURRICULA : defines
    CURRICULA ||--o{ COURSES : includes
    SEMESTERS ||--o{ TEACHING_LOAD_SUBMISSIONS : covers
    SEMESTERS ||--o{ TANDEM_GROUPS : groups_in
    SEMESTERS ||--o{ TEACHING_LOADS : targets
    SEMESTERS ||--o{ PREFLIGHT_OVERRIDES : audits
    SEMESTERS ||--o{ GA_JOBS : schedules
    SEMESTERS ||--o{ SCHEDULES : produces
    LECTURER_CATEGORIES ||--o{ LECTURERS : categorizes
    LECTURERS ||--o{ LECTURER_PREFERENCES : prefers
    LECTURERS ||--o{ TEACHING_LOADS : teaches
    LECTURERS ||--o{ PREFLIGHT_OVERRIDES : overridden_for
    LECTURERS ||--o{ SCHEDULE_CONFLICTS : involves
    ROOM_TYPES ||--o{ ROOMS : classifies
    ROOM_TYPES ||--o{ TEACHING_LOADS : requires
    ROOM_TYPES ||--o{ LECTURER_PREFERENCES : prefers_type
    ROOMS ||--o{ ROOM_BLOCKS : blocked_in
    ROOMS ||--o{ LECTURER_PREFERENCES : prefers_room
    ROOMS ||--o{ SCHEDULE_ITEMS : hosts
    ROOMS ||--o{ SCHEDULE_CONFLICTS : involves
    TIMESLOTS ||--o{ ROOM_BLOCKS : during
    TIMESLOTS ||--o{ LECTURER_PREFERENCES : prefers_slot
    TIMESLOTS ||--o{ SCHEDULE_ITEMS : occupies
    TIMESLOTS ||--o{ SCHEDULE_CONFLICTS : involves
    SESSION_PATTERNS ||--o{ TEACHING_LOADS : formats
    TEACHING_LOAD_SUBMISSIONS ||--o{ TEACHING_LOADS : submits
    TANDEM_GROUPS ||--o{ TEACHING_LOADS : groups
    COURSES ||--o{ TEACHING_LOADS : offered_as
    CONSTRAINT_CONFIGS ||--o{ GA_JOBS : configures
    USERS ||--o{ TEACHING_LOAD_SUBMISSIONS : verifies
    USERS ||--o{ PREFLIGHT_OVERRIDES : creates
    USERS ||--o{ GA_JOBS : triggers
    USERS ||--o{ SCHEDULES : publishes
    GA_JOBS ||--o| SCHEDULES : generates
    SCHEDULES ||--o{ GA_JOBS : base_for_rerun
    SCHEDULES ||--o{ SCHEDULE_ITEMS : contains
    SCHEDULES ||--o{ SCHEDULE_CONFLICTS : records
    TEACHING_LOADS ||--o{ SCHEDULE_ITEMS : assigned_to
    TEACHING_LOADS ||--o{ SCHEDULE_CONFLICTS : primary_ref
    TEACHING_LOADS ||--o{ SCHEDULE_CONFLICTS : related_ref
```

---

## 3. Tabel

Seluruh tabel menggunakan `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`.

### 3.1 Kelompok Akses & Pengguna

#### `users` — Akun pengguna untuk ketiga peran sistem (FR-001, FR-002, FR-003)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `name` | `VARCHAR(120)` | NO | — | Nama lengkap pengguna |
| `email` | `VARCHAR(254)` | NO | — | `UNIQUE` (`uq_users_email`) |
| `password_hash` | `VARCHAR(255)` | NO | — | Output `password_hash()` PHP |
| `role` | `ENUM('admin','academic_operator','faculty_manager')` | NO | — | Allowlist peran |
| `faculty_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `faculties.id`; wajib jika `role = 'faculty_manager'` |
| `is_active` | `TINYINT(1)` | NO | `1` | `0` = nonaktif (ditolak saat login & validasi sesi) |
| `last_login_at` | `DATETIME` | YES | `NULL` | Diperbarui saat login sukses |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- Index: `idx_users_role_active (role, is_active)` → daftar akun per peran & status; `idx_users_faculty_id (faculty_id)` → otorisasi & filter **Pengelola Fakultas**.
- FK: `fk_users_faculty_id` → `faculties.id` `ON DELETE RESTRICT`.
- CHECK: `chk_users_faculty_role` → `(role <> 'faculty_manager') OR (faculty_id IS NOT NULL)`.

---

### 3.2 Kelompok Master Akademik

#### `faculties` — Master fakultas Universitas Klabat (FR-004)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `code` | `VARCHAR(20)` | NO | — | `UNIQUE` (`uq_faculties_code`), mis. `FILKOM`, `FEB`, `FATEK` |
| `name` | `VARCHAR(120)` | NO | — | Nama resmi fakultas |
| `is_active` | `TINYINT(1)` | NO | `1` | — |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

#### `study_programs` — Master program studi per fakultas (FR-004, FR-009)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `faculty_id` | `BIGINT UNSIGNED` | NO | — | FK ke `faculties.id` |
| `code` | `VARCHAR(20)` | NO | — | `UNIQUE` (`uq_study_programs_code`), mis. `IF`, `SI`, `DKV` |
| `name` | `VARCHAR(120)` | NO | — | Nama resmi program studi |
| `is_active` | `TINYINT(1)` | NO | `1` | — |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- Index: `idx_study_programs_faculty_id (faculty_id)` → daftar prodi per fakultas.
- FK: `fk_study_programs_faculty_id` → `faculties.id` `ON DELETE RESTRICT`.

#### `semesters` — Periode akademik aktif untuk penjadwalan (FR-004, H2)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `code` | `VARCHAR(30)` | NO | — | `UNIQUE` (`uq_semesters_code`), mis. `2026-1`, `2026-2`, `2026-S` |
| `name` | `VARCHAR(100)` | NO | — | Mis. `Ganjil 2026/2027` |
| `term_type` | `ENUM('odd','even','summer')` | NO | — | Periode aktif untuk H2 (`Ganjil`/`Genap`/`Summer`) |
| `academic_year` | `VARCHAR(9)` | NO | — | Format `YYYY/YYYY` |
| `start_date` | `DATE` | YES | `NULL` | Opsional |
| `end_date` | `DATE` | YES | `NULL` | Opsional |
| `is_active` | `TINYINT(1)` | NO | `0` | Menandai semester aktif yang sedang dijadwalkan |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- Index: `idx_semesters_active_term (is_active, term_type)` → ambil semester aktif & validasi H2.
- CHECK: `chk_semesters_dates` → `(start_date IS NULL) OR (end_date IS NULL) OR (end_date >= start_date)`.

#### `curricula` — Kurikulum milik program studi (FR-004, FR-009, H1)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `study_program_id` | `BIGINT UNSIGNED` | NO | — | FK ke `study_programs.id` |
| `code` | `VARCHAR(40)` | NO | — | `UNIQUE` (`uq_curricula_code`), mis. `IF-2023` |
| `name` | `VARCHAR(120)` | NO | — | Nama kurikulum |
| `effective_year` | `SMALLINT UNSIGNED` | YES | `NULL` | Tahun berlaku |
| `is_active` | `TINYINT(1)` | NO | `1` | — |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- Index: `idx_curricula_study_program_id (study_program_id)` → dropdown kurikulum per prodi & auto-prodi pada form **Teaching Load**.
- FK: `fk_curricula_study_program_id` → `study_programs.id` `ON DELETE RESTRICT`.

#### `courses` — Mata kuliah dalam satu kurikulum (FR-004, FR-009, H1, H2)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `curriculum_id` | `BIGINT UNSIGNED` | NO | — | FK ke `curricula.id` |
| `code` | `VARCHAR(30)` | NO | — | Kode MK (unik per kurikulum) |
| `name` | `VARCHAR(160)` | NO | — | Nama mata kuliah |
| `credits` | `DECIMAL(4,2)` | NO | — | Jumlah SKS (`> 0`) |
| `semester_level` | `SMALLINT UNSIGNED` | YES | `NULL` | Fleksibel `0–9+` atau `NULL` (matrikulasi/pilihan) |
| `offered_term` | `ENUM('all','odd','even','summer')` | NO | `'all'` | Periode penawaran untuk H2 |
| `is_non_regular` | `TINYINT(1)` | NO | `0` | Default flag **Kelas Non-Reguler** (Skripsi, MBKM, Magang, Independent Study) |
| `is_active` | `TINYINT(1)` | NO | `1` | — |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- Unique: `uq_courses_curriculum_code (curriculum_id, code)` → satu kode MK tidak duplikat dalam kurikulum yang sama, namun boleh sama antar kurikulum/prodi.
- Index: `idx_courses_curr_term_active (curriculum_id, offered_term, is_active)` → filter dropdown MK sesuai kurikulum & semester aktif.
- FK: `fk_courses_curriculum_id` → `curricula.id` `ON DELETE RESTRICT`.
- CHECK: `chk_courses_credits` → `credits > 0`.

---

### 3.3 Kelompok Dosen & Beban Mengajar

#### `lecturer_categories` — Kategori baku `Ket. Dosen` dan default **Batas Beban Mengajar** (FR-005, H11)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `code` | `VARCHAR(30)` | NO | — | `UNIQUE` (`uq_lecturer_categories_code`): `indeks`, `tetap_non_indeks`, `staf` |
| `name` | `VARCHAR(60)` | NO | — | Label baku: `Indeks`, `Tetap non-indeks`, `Staf` |
| `max_load_default` | `DECIMAL(4,2)` | NO | — | Batas default (`Indeks` `16.00`, `Tetap non-indeks` `17.00`, `Staf` `6.00`) |
| `description` | `VARCHAR(255)` | YES | `NULL` | Keterangan kebijakan |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- CHECK: `chk_lecturer_categories_max_load` → `max_load_default > 0`.

#### `lecturers` — Data dosen, override **Batas Beban Mengajar**, dan **Dosen Placeholder** (FR-005, FR-013, H4, H11)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `code` | `VARCHAR(30)` | NO | — | `UNIQUE` (`uq_lecturers_code`), NIDN/kode internal atau kode placeholder |
| `full_name` | `VARCHAR(150)` | NO | — | Nama lengkap (atau mis. `New Teacher 1` untuk placeholder) |
| `lecturer_category_id` | `BIGINT UNSIGNED` | NO | — | FK ke `lecturer_categories.id` |
| `home_faculty_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `faculties.id` (opsional, untuk info lintas fakultas) |
| `max_load_override` | `DECIMAL(4,2)` | YES | `NULL` | Override khusus **Batas Beban Mengajar**; efektif = `COALESCE(max_load_override, max_load_default)` |
| `catatan_load` | `VARCHAR(255)` | YES | `NULL` | Alasan override (mis. jabatan struktural / tugas riset) |
| `is_placeholder` | `TINYINT(1)` | NO | `0` | `1` = **Dosen Placeholder** sementara |
| `is_active` | `TINYINT(1)` | NO | `1` | — |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- Index: `idx_lecturers_category_id (lecturer_category_id)` → join default `max_load_default`; `idx_lecturers_home_faculty_id (home_faculty_id)` → filter per fakultas; `idx_lecturers_placeholder_active (is_placeholder, is_active)` → pisahkan placeholder pada **Validasi Pra-Jadwal**.
- FK: `fk_lecturers_category_id` → `lecturer_categories.id` `ON DELETE RESTRICT`; `fk_lecturers_home_faculty_id` → `faculties.id` `ON DELETE RESTRICT`.
- CHECK: `chk_lecturers_max_load_override` → `(max_load_override IS NULL) OR (max_load_override > 0)`.

#### `lecturer_preferences` — **Preferensi Dosen** opsional untuk S1 & S2 (FR-006, S1, S2)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `lecturer_id` | `BIGINT UNSIGNED` | NO | — | FK ke `lecturers.id` |
| `preference_type` | `ENUM('time','room')` | NO | — | `time` → S1, `room` → S2 |
| `timeslot_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `timeslots.id` (untuk `preference_type = 'time'`) |
| `room_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `rooms.id` (untuk `preference_type = 'room'`, opsional) |
| `room_type_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `room_types.id` (alternatif preferensi jenis ruang) |
| `notes` | `VARCHAR(255)` | YES | `NULL` | Catatan opsional |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- Index: `idx_lecturer_prefs_lecturer_type (lecturer_id, preference_type)` → muat snapshot S1/S2; `idx_lecturer_prefs_timeslot_id (timeslot_id)`, `idx_lecturer_prefs_room_id (room_id)`, `idx_lecturer_prefs_room_type_id (room_type_id)`.
- FK: `fk_lecturer_prefs_lecturer_id` → `lecturers.id` `ON DELETE CASCADE`; `fk_lecturer_prefs_timeslot_id` → `timeslots.id` `ON DELETE RESTRICT`; `fk_lecturer_prefs_room_id` → `rooms.id` `ON DELETE RESTRICT`; `fk_lecturer_prefs_room_type_id` → `room_types.id` `ON DELETE RESTRICT`.
- CHECK: `chk_lecturer_prefs_target` → `(preference_type = 'time' AND timeslot_id IS NOT NULL AND room_id IS NULL AND room_type_id IS NULL) OR (preference_type = 'room' AND timeslot_id IS NULL AND (room_id IS NOT NULL OR room_type_id IS NOT NULL))`.

---

### 3.4 Kelompok Ruangan & **Slot Waktu**

#### `room_types` — Jenis ruangan baku sesuai label `Charge Lab` (FR-007, H8)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `code` | `VARCHAR(30)` | NO | — | `UNIQUE` (`uq_room_types_code`) |
| `name` | `VARCHAR(80)` | NO | — | Mis. `No`, `General Comp.`, `Keyboarding`, `DKV Comp.`, `BYOD Computer Lab` |
| `description` | `VARCHAR(255)` | YES | `NULL` | — |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

#### `rooms` — Master ruangan dan kapasitas (FR-007, H5, H6, H8)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `room_type_id` | `BIGINT UNSIGNED` | NO | — | FK ke `room_types.id` |
| `code` | `VARCHAR(40)` | NO | — | `UNIQUE` (`uq_rooms_code`), mis. `GK1-101` |
| `name` | `VARCHAR(120)` | NO | — | Nama ruangan |
| `building` | `VARCHAR(80)` | YES | `NULL` | Gedung/lokasi |
| `capacity` | `SMALLINT UNSIGNED` | NO | — | Kapasitas kursi (`> 0`) |
| `is_active` | `TINYINT(1)` | NO | `1` | — |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- Index: `idx_rooms_type_cap_active (room_type_id, is_active, capacity)` → pemilihan ruangan kandidat di GA & cek kapasitas kasar **Validasi Pra-Jadwal**.
- FK: `fk_rooms_room_type_id` → `room_types.id` `ON DELETE RESTRICT`.
- CHECK: `chk_rooms_capacity` → `capacity > 0`.

#### `timeslots` — Master **Slot Waktu** resmi Universitas Klabat (FR-008, H9, H10)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `code` | `VARCHAR(30)` | NO | — | `UNIQUE` (`uq_timeslots_code`), mis. `MON-0700-90` |
| `day_of_week` | `TINYINT UNSIGNED` | NO | — | `1` = Senin s.d. `7` = Minggu |
| `start_time` | `TIME` | NO | — | Jam mulai blok resmi (termasuk jeda 10 menit awal) |
| `end_time` | `TIME` | NO | — | Jam selesai blok resmi |
| `prep_minutes` | `TINYINT UNSIGNED` | NO | `10` | Jeda persiapan & absensi di awal jam kelas |
| `duration_minutes` | `SMALLINT UNSIGNED` | NO | — | `60`, `90`, `120`, atau `150` menit |
| `is_active` | `TINYINT(1)` | NO | `1` | H10: hanya slot aktif yang valid |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- Unique: `uq_timeslots_day_start_dur (day_of_week, start_time, duration_minutes)` → cegah duplikasi slot identik.
- Index: `idx_timeslots_dur_active_day (duration_minutes, is_active, day_of_week, start_time)` → kandidat slot per durasi **Pola Sesi** saat inisialisasi/mutasi GA.
- CHECK: `chk_timeslots_day` → `day_of_week BETWEEN 1 AND 7`; `chk_timeslots_time` → `end_time > start_time`; `chk_timeslots_duration` → `duration_minutes IN (60, 90, 120, 150)`.

#### `room_blocks` — Blokir ketersediaan ruangan pada **Slot Waktu** tertentu (FR-007, H7)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `room_id` | `BIGINT UNSIGNED` | NO | — | FK ke `rooms.id` |
| `timeslot_id` | `BIGINT UNSIGNED` | NO | — | FK ke `timeslots.id` |
| `semester_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `semesters.id`; `NULL` = blokir permanen lintas semester |
| `reason` | `VARCHAR(255)` | YES | `NULL` | Alasan blokir (perawatan, rapat tetap, dsb.) |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- Index: `idx_room_blocks_lookup (semester_id, room_id, timeslot_id)` → lookup blokir H7 saat membangun `SchedulingSnapshot`.
- FK: `fk_room_blocks_room_id` → `rooms.id` `ON DELETE RESTRICT`; `fk_room_blocks_timeslot_id` → `timeslots.id` `ON DELETE RESTRICT`; `fk_room_blocks_semester_id` → `semesters.id` `ON DELETE RESTRICT`.

---

### 3.5 Kelompok **Teaching Load**

#### `session_patterns` — Master **Pola Sesi** resmi 1–6 SKS (FR-010, H9)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `code` | `VARCHAR(20)` | NO | — | `UNIQUE` (`uq_session_patterns_code`), mis. `3SKS_2x90` |
| `label` | `VARCHAR(60)` | NO | — | Mis. `3 SKS (2×1,5 jam)` |
| `credits` | `TINYINT UNSIGNED` | NO | — | `1` s.d. `6` |
| `meetings_per_week` | `TINYINT UNSIGNED` | NO | — | Jumlah pertemuan per minggu (`1`–`3`) |
| `duration_minutes` | `SMALLINT UNSIGNED` | NO | — | `60`, `90`, `120`, atau `150` menit |
| `is_active` | `TINYINT(1)` | NO | `1` | — |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- CHECK: `chk_session_patterns_credits` → `credits BETWEEN 1 AND 6`; `chk_session_patterns_meetings` → `meetings_per_week BETWEEN 1 AND 3`; `chk_session_patterns_dur` → `duration_minutes IN (60, 90, 120, 150)`.

#### `teaching_load_submissions` — Header siklus pengajuan **Teaching Load** per fakultas & semester (FR-015, FR-016)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `faculty_id` | `BIGINT UNSIGNED` | NO | — | FK ke `faculties.id` |
| `semester_id` | `BIGINT UNSIGNED` | NO | — | FK ke `semesters.id` |
| `status` | `ENUM('draft','submitted','verified')` | NO | `'draft'` | **Draft Teaching Load** / **Diajukan** / **Terverifikasi** |
| `submitted_by` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `users.id` |
| `submitted_at` | `DATETIME` | YES | `NULL` | — |
| `verified_by` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `users.id` |
| `verified_at` | `DATETIME` | YES | `NULL` | — |
| `revision_note` | `TEXT` | YES | `NULL` | Catatan pengembalian revisi dari **Operator Akademik** |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- Unique: `uq_tl_submissions_fac_sem (faculty_id, semester_id)` → satu header pengajuan aktif per fakultas per semester.
- Index: `idx_tl_submissions_sem_status (semester_id, status)` → antrean verifikasi **Operator Akademik**.
- FK: `fk_tl_submissions_faculty_id` → `faculties.id` `ON DELETE RESTRICT`; `fk_tl_submissions_semester_id` → `semesters.id` `ON DELETE RESTRICT`; `fk_tl_submissions_submitted_by` → `users.id` `ON DELETE RESTRICT`; `fk_tl_submissions_verified_by` → `users.id` `ON DELETE RESTRICT`.

#### `tandem_groups` — Pengelompokan eksplisit **Grup Tandem** lintas 2–4 prodi (FR-012, H3)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `semester_id` | `BIGINT UNSIGNED` | NO | — | FK ke `semesters.id` |
| `code` | `VARCHAR(40)` | NO | — | Kode grup unik per semester |
| `name` | `VARCHAR(120)` | NO | — | Nama deskriptif (mis. `Basic Computer + Keyboarding A`) |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- Unique: `uq_tandem_groups_sem_code (semester_id, code)`.
- FK: `fk_tandem_groups_semester_id` → `semesters.id` `ON DELETE RESTRICT`.

#### `teaching_loads` — Baris penawaran kelas mata kuliah pada **Teaching Load** (FR-009 s.d. FR-016, H1–H11)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `submission_id` | `BIGINT UNSIGNED` | NO | — | FK ke `teaching_load_submissions.id` |
| `semester_id` | `BIGINT UNSIGNED` | NO | — | FK ke `semesters.id` (didenormalisasi untuk indeks & constraint **Grup Tandem**) |
| `faculty_id` | `BIGINT UNSIGNED` | NO | — | FK ke `faculties.id` (otorisasi per fakultas) |
| `curriculum_id` | `BIGINT UNSIGNED` | NO | — | FK ke `curricula.id` |
| `study_program_id` | `BIGINT UNSIGNED` | NO | — | FK ke `study_programs.id` (auto-terisi dari kurikulum) |
| `course_id` | `BIGINT UNSIGNED` | NO | — | FK ke `courses.id` |
| `lecturer_id` | `BIGINT UNSIGNED` | NO | — | FK ke `lecturers.id` (termasuk **Dosen Placeholder**) |
| `tandem_group_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `tandem_groups.id` (**Grup Tandem** opsional) |
| `parallel_class` | `VARCHAR(10)` | NO | `'A'` | Label kelas paralel (`A`, `B`, `C`, dst.) |
| `credits` | `DECIMAL(4,2)` | NO | — | Snapshot SKS kelas |
| `load_value` | `DECIMAL(4,2)` | NO | — | Beban mengajar SKS untuk kalkulasi **Total Load** (mendukung `1.50` dsb.) |
| `estimasi_peserta` | `SMALLINT UNSIGNED` | NO | `0` | Dari **Pre-registration** atau input manual (`>= 0`) |
| `room_type_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `room_types.id` (`kebutuhan_jenis_ruangan`; wajib jika `perlu_dijadwalkan = 1`) |
| `session_pattern_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `session_patterns.id` (**Pola Sesi**; wajib jika `perlu_dijadwalkan = 1`) |
| `perlu_dijadwalkan` | `TINYINT(1)` | NO | `1` | `0` = **Kelas Non-Reguler** (tetap dihitung di **Total Load**, dikecualikan dari GA) |
| `notes` | `VARCHAR(255)` | YES | `NULL` | Catatan opsional |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- Unique: `uq_tl_sem_course_parallel (semester_id, course_id, parallel_class)` → cegah kelas paralel ganda untuk MK & semester yang sama.
- Index: `idx_tl_submission_id (submission_id)` → tampilkan baris per pengajuan; `idx_tl_sem_lecturer (semester_id, lecturer_id)` → hitung **Total Load** real-time & H11; `idx_tl_sem_sched (semester_id, perlu_dijadwalkan)` → ambil kelas reguler untuk **Validasi Pra-Jadwal** & snapshot GA; `idx_tl_tandem_group_id (tandem_group_id)` → gabung gen **Grup Tandem** (H3).
- FK: `fk_tl_submission_id` → `teaching_load_submissions.id` `ON DELETE RESTRICT`; `fk_tl_semester_id` → `semesters.id` `ON DELETE RESTRICT`; `fk_tl_faculty_id` → `faculties.id` `ON DELETE RESTRICT`; `fk_tl_curriculum_id` → `curricula.id` `ON DELETE RESTRICT`; `fk_tl_study_program_id` → `study_programs.id` `ON DELETE RESTRICT`; `fk_tl_course_id` → `courses.id` `ON DELETE RESTRICT`; `fk_tl_lecturer_id` → `lecturers.id` `ON DELETE RESTRICT`; `fk_tl_tandem_group_id` → `tandem_groups.id` `ON DELETE RESTRICT`; `fk_tl_room_type_id` → `room_types.id` `ON DELETE RESTRICT`; `fk_tl_session_pattern_id` → `session_patterns.id` `ON DELETE RESTRICT`.
- CHECK: `chk_tl_credits` → `credits > 0`; `chk_tl_load_value` → `load_value >= 0`; `chk_tl_regular_attrs` → `(perlu_dijadwalkan = 0) OR (room_type_id IS NOT NULL AND session_pattern_id IS NOT NULL)`.

---

### 3.6 Kelompok Konfigurasi, **Validasi Pra-Jadwal** & GA Jobs

#### `constraint_configs` — Konfigurasi bobot H/S, **Ambang Peringatan**, dan parameter GA (FR-017)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `name` | `VARCHAR(80)` | NO | — | `UNIQUE` (`uq_constraint_configs_name`), mis. `Default Unklab` |
| `hard_weight` | `DECIMAL(6,2)` | NO | `10.00` | `W_H` (default `10`) |
| `s1_weight` | `DECIMAL(5,4)` | NO | `0.2000` | Bobot preferensi waktu dosen |
| `s2_weight` | `DECIMAL(5,4)` | NO | `0.2500` | Bobot preferensi ruangan dosen |
| `s3_weight` | `DECIMAL(5,4)` | NO | `0.2000` | Bobot kepadatan jadwal dosen |
| `s4_weight` | `DECIMAL(5,4)` | NO | `0.1500` | Bobot distribusi jadwal dosen |
| `s5_weight` | `DECIMAL(5,4)` | NO | `0.2000` | Bobot distribusi mata kuliah |
| `warning_threshold` | `DECIMAL(5,4)` | NO | `0.3000` | **Ambang Peringatan** (`Feasible` vs `Feasible with Warnings`) |
| `population_size` | `SMALLINT UNSIGNED` | NO | `30` | Default dari `.env.example` (`15`, `30`, `60`) |
| `crossover_rate` | `DECIMAL(4,3)` | NO | `0.800` | Uniform Crossover (`0.8`) |
| `mutation_rate` | `DECIMAL(4,3)` | NO | `0.050` | Mutasi per gen (`0.05`) |
| `tournament_size` | `TINYINT UNSIGNED` | NO | `2` | Tournament Selection (`k = 2`) |
| `max_repair_iterations` | `TINYINT UNSIGNED` | NO | `10` | Maks iterasi Repair |
| `stagnation_limit` | `SMALLINT UNSIGNED` | NO | `10` | Berhenti bila stagnan N generasi |
| `max_generations` | `SMALLINT UNSIGNED` | NO | `100` | Batas generasi awal (`100`) |
| `is_default` | `TINYINT(1)` | NO | `0` | Menandai profil konfigurasi aktif default |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- CHECK: `chk_cc_weights_pos` → `hard_weight > 0 AND warning_threshold >= 0 AND warning_threshold <= 1`; `chk_cc_rates` → `crossover_rate BETWEEN 0 AND 1 AND mutation_rate BETWEEN 0 AND 1`; `chk_cc_ga_params` → `population_size >= 2 AND tournament_size >= 2 AND max_generations >= 1`.

#### `preflight_overrides` — Jejak audit **Override Beban Mengajar** (H11) pada **Validasi Pra-Jadwal** (FR-019)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `semester_id` | `BIGINT UNSIGNED` | NO | — | FK ke `semesters.id` |
| `lecturer_id` | `BIGINT UNSIGNED` | NO | — | FK ke `lecturers.id` |
| `constraint_code` | `VARCHAR(8)` | NO | `'H11'` | Default `'H11'` (khusus override beban) |
| `actual_load` | `DECIMAL(5,2)` | NO | — | **Total Load** aktual saat override dicatat |
| `effective_max_load` | `DECIMAL(5,2)` | NO | — | `COALESCE(max_load_override, max_load_default)` saat itu |
| `reason` | `TEXT` | NO | — | Alasan wajib dari **Operator Akademik** |
| `overridden_by` | `BIGINT UNSIGNED` | NO | — | FK ke `users.id` |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | Audit append-only |

- Index: `idx_preflight_ov_sem_lect (semester_id, lecturer_id)` → cek apakah pelanggaran H11 dosen sudah di-override pada semester tersebut.
- FK: `fk_preflight_ov_semester_id` → `semesters.id` `ON DELETE RESTRICT`; `fk_preflight_ov_lecturer_id` → `lecturers.id` `ON DELETE RESTRICT`; `fk_preflight_ov_user_id` → `users.id` `ON DELETE RESTRICT`.
- CHECK: `chk_preflight_ov_code` → `constraint_code = 'H11'`.

#### `ga_jobs` — Antrean & progres eksekusi worker PHP CLI asinkron (FR-020, FR-021, ADR-0002)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `semester_id` | `BIGINT UNSIGNED` | NO | — | FK ke `semesters.id` |
| `constraint_config_id` | `BIGINT UNSIGNED` | NO | — | FK ke `constraint_configs.id` |
| `base_schedule_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `schedules.id` (sumber gen **Lock** saat GA ulang) |
| `triggered_by` | `BIGINT UNSIGNED` | NO | — | FK ke `users.id` |
| `status` | `ENUM('queued','running','completed','failed','cancelled')` | NO | `'queued'` | Siklus hidup job |
| `seed` | `INT UNSIGNED` | NO | — | Seed PRNG (`Mt19937`) untuk determinisme |
| `params_json` | `JSON` | NO | — | Snapshot parameter GA & bobot saat job dibuat |
| `current_generation` | `SMALLINT UNSIGNED` | NO | `0` | Progres generasi saat ini |
| `max_generations` | `SMALLINT UNSIGNED` | NO | — | Target batas generasi |
| `best_fitness` | `DECIMAL(12,8)` | YES | `NULL` | Fitness terbaik *best-so-far* |
| `avg_fitness` | `DECIMAL(12,8)` | YES | `NULL` | Fitness rata-rata populasi generasi terakhir |
| `hard_violations` | `INT UNSIGNED` | YES | `NULL` | Nilai `H(s)` *best-so-far* |
| `soft_penalty` | `DECIMAL(10,6)` | YES | `NULL` | Nilai `S(s)` *best-so-far* |
| `worker_pid` | `INT UNSIGNED` | YES | `NULL` | PID proses OS worker PHP CLI |
| `heartbeat_at` | `DATETIME` | YES | `NULL` | Deteksi *stale job* |
| `started_at` | `DATETIME` | YES | `NULL` | — |
| `finished_at` | `DATETIME` | YES | `NULL` | — |
| `error_message` | `TEXT` | YES | `NULL` | Diisi jika `status = 'failed'` |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- Index: `idx_ga_jobs_sem_status (semester_id, status)` → cek job aktif (`queued`/`running`) & riwayat run per semester; `idx_ga_jobs_status_heartbeat (status, heartbeat_at)` → pemulihan *stale job*.
- FK: `fk_ga_jobs_semester_id` → `semesters.id` `ON DELETE RESTRICT`; `fk_ga_jobs_config_id` → `constraint_configs.id` `ON DELETE RESTRICT`; `fk_ga_jobs_base_schedule_id` → `schedules.id` `ON DELETE SET NULL` (ditambahkan via `ALTER TABLE` untuk memutus siklus FK `ga_jobs` ↔ `schedules`); `fk_ga_jobs_triggered_by` → `users.id` `ON DELETE RESTRICT`.

---

### 3.7 Kelompok Hasil Jadwal

#### `schedules` — Header jadwal hasil GA / **Draft Jadwal** / terpublikasi (FR-022, FR-023, FR-026, ADR-0003)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `semester_id` | `BIGINT UNSIGNED` | NO | — | FK ke `semesters.id` |
| `ga_job_id` | `BIGINT UNSIGNED` | YES | `NULL` | `UNIQUE` (`uq_schedules_ga_job_id`); FK ke `ga_jobs.id` |
| `name` | `VARCHAR(120)` | NO | — | Nama/label jadwal (mis. `Run #3 - Ganjil 2026/2027`) |
| `status` | `ENUM('feasible','feasible_with_warnings','not_feasible')` | NO | — | **Feasible** / **Feasible with Warnings** / **Not Feasible** |
| `publication_status` | `ENUM('draft','published')` | NO | `'draft'` | **Draft Jadwal** / Dipublikasikan |
| `hard_violations` | `INT UNSIGNED` | NO | `0` | Total `H(s)` |
| `soft_penalty` | `DECIMAL(10,6)` | NO | `0.000000` | Total `S(s) ∈ [0,1]` |
| `s1_penalty` | `DECIMAL(10,6)` | NO | `0.000000` | Komponen S1 |
| `s2_penalty` | `DECIMAL(10,6)` | NO | `0.000000` | Komponen S2 |
| `s3_penalty` | `DECIMAL(10,6)` | NO | `0.000000` | Komponen S3 |
| `s4_penalty` | `DECIMAL(10,6)` | NO | `0.000000` | Komponen S4 |
| `s5_penalty` | `DECIMAL(10,6)` | NO | `0.000000` | Komponen S5 |
| `fitness` | `DECIMAL(12,8)` | NO | `0.00000000` | `1 / (1 + f(s))` |
| `published_by` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `users.id` |
| `published_at` | `DATETIME` | YES | `NULL` | — |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- Index: `idx_schedules_sem_pub (semester_id, publication_status, status)` → daftar jadwal aktif & gate ekspor.
- FK: `fk_schedules_semester_id` → `semesters.id` `ON DELETE RESTRICT`; `fk_schedules_ga_job_id` → `ga_jobs.id` `ON DELETE RESTRICT`; `fk_schedules_published_by` → `users.id` `ON DELETE RESTRICT`.
- CHECK: `chk_schedules_publish_gate` → `(publication_status <> 'published') OR (status IN ('feasible','feasible_with_warnings') AND hard_violations = 0)`.

#### `schedule_items` — Alokasi ruangan & **Slot Waktu** per sesi kelas terjadwal (FR-024, FR-025, FR-027, FR-028)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `schedule_id` | `BIGINT UNSIGNED` | NO | — | FK ke `schedules.id` |
| `teaching_load_id` | `BIGINT UNSIGNED` | NO | — | FK ke `teaching_loads.id` |
| `session_number` | `TINYINT UNSIGNED` | NO | `1` | Pertemuan ke-1..N sesuai `session_patterns.meetings_per_week` |
| `room_id` | `BIGINT UNSIGNED` | NO | — | FK ke `rooms.id` |
| `timeslot_id` | `BIGINT UNSIGNED` | NO | — | FK ke `timeslots.id` |
| `is_locked` | `TINYINT(1)` | NO | `0` | **Penguncian Kelas (Lock)** |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | — |

- Unique: `uq_sched_items_session (schedule_id, teaching_load_id, session_number)` → satu sesi kelas tidak muncul dua kali dalam satu jadwal.
- Index: `idx_sched_items_room_slot (schedule_id, room_id, timeslot_id)` → cek bentrok ruangan (H5) & filter ruangan/waktu; `idx_sched_items_tl (schedule_id, teaching_load_id)` → lookup seluruh sesi satu kelas & **Lock**; `idx_sched_items_slot (schedule_id, timeslot_id)` → filter per **Slot Waktu**.
- FK: `fk_sched_items_schedule_id` → `schedules.id` `ON DELETE CASCADE`; `fk_sched_items_tl_id` → `teaching_loads.id` `ON DELETE RESTRICT`; `fk_sched_items_room_id` → `rooms.id` `ON DELETE RESTRICT`; `fk_sched_items_timeslot_id` → `timeslots.id` `ON DELETE RESTRICT`.
- CHECK: `chk_sched_items_session_num` → `session_number BETWEEN 1 AND 3`.

#### `schedule_conflicts` — Rincian konflik per constraint untuk **Draft Jadwal** `Not Feasible` & editor manual (FR-023, FR-024)

| Kolom | Tipe | Null | Default | Key / Aturan |
| --- | --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | PK |
| `schedule_id` | `BIGINT UNSIGNED` | NO | — | FK ke `schedules.id` |
| `constraint_code` | `VARCHAR(8)` | NO | — | `H1`..`H11` atau `S1`..`S5` |
| `severity` | `ENUM('hard','soft')` | NO | `'hard'` | — |
| `teaching_load_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `teaching_loads.id` |
| `related_teaching_load_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `teaching_loads.id` (kelas pembanding pada bentrok H4/H5) |
| `lecturer_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `lecturers.id` |
| `room_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `rooms.id` |
| `timeslot_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK ke `timeslots.id` |
| `description` | `VARCHAR(500)` | NO | — | Ringkasan konflik yang ramah pengguna |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — |

- Index: `idx_sched_conflicts_sched_code (schedule_id, severity, constraint_code)` → tampilkan daftar konflik terkelompok per hard constraint.
- FK: `fk_sched_conflicts_schedule_id` → `schedules.id` `ON DELETE CASCADE`; `fk_sched_conflicts_tl_id` → `teaching_loads.id` `ON DELETE RESTRICT`; `fk_sched_conflicts_rel_tl_id` → `teaching_loads.id` `ON DELETE RESTRICT`; `fk_sched_conflicts_lecturer_id` → `lecturers.id` `ON DELETE RESTRICT`; `fk_sched_conflicts_room_id` → `rooms.id` `ON DELETE RESTRICT`; `fk_sched_conflicts_timeslot_id` → `timeslots.id` `ON DELETE RESTRICT`.

---

## 4. Keputusan Desain

1. **Pemisahan `teaching_load_submissions` dari `teaching_loads`:** status siklus **Draft Teaching Load** → **Diajukan** → **Terverifikasi** berlaku per fakultas per semester (bukan per baris kelas), sehingga tidak terjadi status campur aduk dalam satu fakultas dan otorisasi penguncian saat `submitted`/`verified` lebih sederhana. *Alternatif ditolak:* kolom `status` di setiap baris `teaching_loads`.
2. **Satu gen `teaching_loads` → banyak baris `schedule_items`:** kelas seperti 3 SKS `2×1,5 jam` membutuhkan 2 baris `schedule_items` dengan `session_number` `1` dan `2` yang merujuk `teaching_load_id` sama. Di mesin GA (`app/GA/`), seluruh sesinya tetap diperlakukan sebagai satu gen agar pewarisan dan **Penguncian Kelas (Lock)** konsisten. *Alternatif ditolak:* menyimpan kolom `timeslot_id_1`, `timeslot_id_2`, `timeslot_id_3` yang kaku dan menyulitkan indeks bentrok.
3. **Denormalisasi ringan `semester_id` dan `faculty_id` pada `teaching_loads`:** mempercepat otorisasi per fakultas (**Pengelola Fakultas**), kalkulasi **Total Load** per `(semester_id, lecturer_id)`, serta `UNIQUE (semester_id, course_id, parallel_class)` tanpa join berlapis. Konsistensi dijaga oleh `TeachingLoadWorkflowService` saat insert/update.
4. **Snapshot `params_json` pada `ga_jobs`:** jika **Operator Akademik** mengubah bobot di `constraint_configs` setelah job dijalankan, riwayat run tetap menyimpan parameter persis saat komputasi berlangsung (penting untuk reproduksibilitas benchmark 90-run).
5. **Gate publikasi ganda (`Service` + `CHECK` constraint DB):** `chk_schedules_publish_gate` menjamin di level InnoDB bahwa tidak mungkin ada baris `schedules` berstatus `published` dengan `hard_violations > 0` atau status `not_feasible` ([ADR-0003](../adr/0003-preflight-check-and-draft-not-feasible.md)).
6. **Pemecahan siklus FK `ga_jobs` ↔ `schedules`:** `schedules.ga_job_id` menunjuk ke `ga_jobs` (hasil run), sementara `ga_jobs.base_schedule_id` menunjuk ke `schedules` (jadwal acuan gen **Lock** saat GA ulang). Siklus dipecahkan dengan menambahkan `fk_ga_jobs_base_schedule_id` lewat `ALTER TABLE` di migrasi terakhir.
7. **Tidak memakai `ON DELETE CASCADE` untuk data master:** hanya `lecturer_preferences`, `schedule_items`, dan `schedule_conflicts` yang menggunakan `CASCADE` terhadap induk langsungnya; seluruh referensi data master memakai `ON DELETE RESTRICT` agar riwayat **Teaching Load** dan jadwal terpublikasi tidak pernah terhapus tanpa sengaja.

---

## 5. Query Utama

| ID | Fungsi Query | Frekuensi Perkiraan | Index yang Dipakai |
| --- | --- | --- | --- |
| Q1 | Login & validasi sesi (`users` by `email`) | Setiap login / request | `uq_users_email` |
| Q2 | Daftar **Teaching Load** per pengajuan fakultas | Tinggi saat penyusunan | `idx_tl_submission_id` |
| Q3 | Hitung **Total Load** dosen per semester (reguler + **Kelas Non-Reguler**) & cek H11 | Sangat tinggi (real-time AJAX) | `idx_tl_sem_lecturer` |
| Q4 | Muat `SchedulingSnapshot` (`teaching_loads` `Terverifikasi` + `perlu_dijadwalkan = 1`, `rooms`, `room_blocks`, `timeslots`, `lecturer_preferences`) | 1× per run GA | `idx_tl_submissions_sem_status`, `idx_tl_sem_sched`, `idx_rooms_type_cap_active`, `idx_room_blocks_lookup`, `idx_timeslots_dur_active_day`, `idx_lecturer_prefs_lecturer_type` |
| Q5 | Polling progres job GA (`ga_jobs` by `id`) & deteksi *stale job* | Tiap 1–2 detik saat GA berjalan | PK `ga_jobs.id`, `idx_ga_jobs_status_heartbeat` |
| Q6 | Cek bentrok ruangan (H5) & dosen (H4) saat edit manual real-time | Interaktif di editor jadwal | `idx_sched_items_room_slot`, `idx_sched_items_slot`, `idx_tl_sem_lecturer` |
| Q7 | Tampilkan & filter jadwal multi-kriteria (fakultas, prodi, dosen, MK, ruangan, **Slot Waktu**) | Tinggi saat tinjauan/ekspor | `idx_sched_items_tl`, `idx_sched_items_room_slot`, `idx_sched_items_slot` |
| Q8 | Ambil rincian konflik `Not Feasible` per hard constraint | Setiap membuka **Draft Jadwal** | `idx_sched_conflicts_sched_code` |

---

## 6. Data Seed

### Referensi / Baku (Aman dijalankan ulang di semua environment, idempoten)

| Tabel | Natural Unique Key | Baris Awal |
| --- | --- | --- |
| `users` | `email` | 1 akun **Admin** awal (email & password wajib dibaca dari `.env`, disimpan dengan `password_hash()`) |
| `lecturer_categories` | `code` | `indeks` (`16.00`), `tetap_non_indeks` (`17.00`), `staf` (`6.00`) |
| `room_types` | `code` | `regular` (`No`), `general_comp` (`General Comp.`), `keyboarding` (`Keyboarding`), `dkv_comp` (`DKV Comp.`), `byod_lab` (`BYOD Computer Lab`) |
| `rooms` | `code` | Daftar ruangan dari sheet `RUANGAN` `FILKOM_Teaching_Load.xlsx` |
| `session_patterns` | `code` | 8 **Pola Sesi** resmi 1–6 SKS (`1×1 jam`, `1×2 jam`, `2×1 jam`, `3 SKS 1×2 jam`, `3 SKS 2×1,5 jam`, `4 SKS 2×2 jam`, `5 SKS 2×2,5 jam`, `6 SKS 3×2 jam`) |
| `timeslots` | `(day_of_week, start_time, duration_minutes)` | **Slot Waktu** resmi Unklab per hari aktif (Senin–Jumat) untuk durasi `60`, `90`, `120`, `150` menit dengan `prep_minutes = 10` |
| `constraint_configs` | `name` | `Default Unklab` (`W_H = 10`, `S1–S5 = 0.20/0.25/0.20/0.15/0.20`, `warning_threshold = 0.30`, `population_size = 30`, `crossover_rate = 0.80`, `mutation_rate = 0.05`, `max_generations = 100`, `is_default = 1`) |

### Pengembangan / Uji (Diblokir di produksi bila `APP_ENV=production`)

| Tabel | Volume / Cakupan |
| --- | --- |
| `faculties`, `study_programs`, `semesters`, `curricula`, `courses` | Data contoh FILKOM (`IF`, `SI`, `DKV`) + dataset **D3 sintetis** seluruh fakultas/prodi Unklab |
| `lecturers`, `lecturer_preferences` | Data dosen sintetis (termasuk contoh **Dosen Placeholder** & lintas fakultas) |
| `teaching_load_submissions`, `tandem_groups`, `teaching_loads` | Dataset uji D1 (1 prodi), D2 (pola FILKOM 1 fakultas), dan D3 sintetis (seluruh fakultas) |
| `users` | Akun uji **Pengelola Fakultas** & **Operator Akademik** (password dari `.env`, tanpa data pribadi nyata) |

---

## 7. Urutan Migrasi

Urutan file migrasi SQL pada `database/migrations/` (tabel induk selalu dibuat sebelum anak):

1. `0001_create_faculties_table.sql` — `faculties`
2. `0002_create_users_table.sql` — `users`
3. `0003_create_academic_master_tables.sql` — `study_programs`, `semesters`, `curricula`, `courses`
4. `0004_create_lecturer_tables.sql` — `lecturer_categories`, `lecturers`
5. `0005_create_room_and_timeslot_tables.sql` — `room_types`, `rooms`, `timeslots`, `room_blocks`
6. `0006_create_lecturer_preferences_table.sql` — `lecturer_preferences`
7. `0007_create_teaching_load_tables.sql` — `session_patterns`, `teaching_load_submissions`, `tandem_groups`, `teaching_loads`
8. `0008_create_constraint_and_preflight_tables.sql` — `constraint_configs`, `preflight_overrides`
9. `0009_create_ga_and_schedule_tables.sql` — `ga_jobs`, `schedules`, `schedule_items`, `schedule_conflicts`
10. `0010_add_ga_jobs_base_schedule_fk.sql` — `ALTER TABLE ga_jobs ADD CONSTRAINT fk_ga_jobs_base_schedule_id ...` (memutus siklus FK `ga_jobs` ↔ `schedules`)

---

## 8. Riwayat Perubahan

- **2026-12-28 (draft):** Penyusunan awal desain database lengkap berdasarkan `docs/ARCHITECTURE.md`, `docs/SPEC.md`, `docs/GLOSSARY.md`, `docs/standarts/PHP_STANDART.md`, `docs/project_brief.md`, dan `.env.example`.
- **2026-12-28 (approved):** Desain database disetujui oleh pengguna sebagai *baseline* implementasi skema.
