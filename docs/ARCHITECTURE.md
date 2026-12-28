# Desain Arsitektur Sistem JADSTAR

> **Status:** Draft untuk Peninjauan (selaras dengan [SPEC.md](./SPEC.md), [prd-srs.md](./prd-srs.md), [project_brief.md](./project_brief.md), [PHP_STANDART.md](./standarts/PHP_STANDART.md), [GLOSSARY.md](./GLOSSARY.md), dan [ADR-0001 s.d. ADR-0006](./adr/)).
>
> **Pola Arsitektur:** **Modular Monolith** berbasis **custom PHP MVC** (tanpa framework eksternal) dengan **PHP CLI Worker asinkron** untuk eksekusi Genetic Algorithm (GA).

---

## 1. Ringkasan Kebutuhan

### 1.1 Kebutuhan Fungsional (Dikelompokkan per Modul)

| Modul | Cakupan FR | Pengguna Utama | Ringkasan Tanggung Jawab |
| --- | --- | --- | --- |
| **Auth** | FR-001, FR-003 | Semua peran | Login/logout aman, hardening sesi, CSRF, dan otorisasi RBAC per halaman & per record |
| **Users** | FR-002 | **Admin** | CRUD dan aktivasi/nonaktivasi akun untuk seluruh peran |
| **MasterData** | FR-004 s.d. FR-008 | **Operator Akademik** | Fakultas, prodi, semester (`0–9+`/kosong), kurikulum, mata kuliah, dosen (`Ket. Dosen`, **Batas Beban Mengajar** default & override, **Dosen Placeholder**, **Preferensi Dosen**), ruangan, jenis ruangan, blokir ruangan, dan **Slot Waktu** resmi Unklab |
| **TeachingLoad** | FR-009 s.d. FR-016 | **Pengelola Fakultas**, **Operator Akademik** | Penyusunan **Teaching Load** interaktif di web (auto-prodi dari kurikulum, paralel, `estimasi_peserta` dari **Pre-registration**, **Pola Sesi**, **Kelas Non-Reguler**, **Grup Tandem**, **Dosen Placeholder**, kalkulasi **Total Load** real-time + peringatan H11), serta siklus **Draft Teaching Load** → **Diajukan** → **Terverifikasi** |
| **ConstraintConfig** | FR-017 | **Operator Akademik** | Konfigurasi bobot hard constraint (`W_H = 10`), soft constraint (S1–S5), **Ambang Peringatan** (`0,30`), dan parameter GA (populasi, crossover, mutasi, batas generasi, seed) |
| **Preflight** | FR-018, FR-019 | **Operator Akademik** | **Validasi Pra-Jadwal** deterministik (kelengkapan atribut, kecukupan kapasitas kasar, H11, total jam dosen vs **Slot Waktu**), pemblokiran *blocker* kritis, dan **Override Beban Mengajar** beraudit |
| **Scheduling** | FR-020 s.d. FR-027 | **Operator Akademik** | Orkestrasi job GA asinkron (`ga_jobs`), polling progres AJAX, evaluasi status (**Feasible**, **Feasible with Warnings**, **Not Feasible**), penyimpanan **Draft Jadwal** + daftar konflik H1–H11, edit manual tervalidasi real-time, **Penguncian Kelas (Lock)**, gate publikasi (`H(s) = 0`), dan filter jadwal multi-kriteria |
| **Export** | FR-028 | **Operator Akademik** | **Ekspor Excel Berformat SIU** (PhpSpreadsheet: `Room`, `Day`, `Start`, `End`) dan laporan **PDF** (Dompdf), hanya untuk jadwal dengan `H(s) = 0` |

**Di luar cakupan arsitektur:** jadwal UTS/UAS, proses KRS & deteksi bentrok mahasiswa individual, integrasi API/DB langsung ke **SIU (Sistem Informasi Unklab)**, fitur **impor Excel**, alur persetujuan eksternal Warek I / Komite Akademik, dan algoritma regenerasi parsial khusus ([ADR-0001](./adr/0001-excel-bridge-instead-of-siu-integration.md)).

### 1.2 Kebutuhan Non-Fungsional (NFR)

| Kategori | Target / Spesifikasi | Sumber |
| --- | --- | --- |
| **Performa (HTTP)** | Respons HTTP normal (non-GA) `≤ 3 detik` | [SPEC.md](./SPEC.md) |
| **Performa (GA)** | 100 generasi di VPS 2 vCPU / 2 GB RAM: D1 `≤ 10 detik`, D2 `≤ 60 detik`, D3 `≤ 5 menit` per run; *zero DB query* di dalam loop evolusi (indeks in-memory) | [SPEC.md](./SPEC.md), [prd-srs.md](./prd-srs.md) |
| **Ketersediaan** | *Best-effort* selama periode penyusunan jadwal & pengujian di VPS tunggal (tanpa SLA 24/7 formal) | [SPEC.md](./SPEC.md) |
| **Keandalan & Pemulihan** | Backup harian MySQL (`mysqldump`) dan sebelum rilis besar; worker CLI crash/timeout menandai `ga_jobs.status = 'failed'` tanpa merusak **Teaching Load** atau jadwal terpublikasi | [SPEC.md](./SPEC.md), [ADR-0002](./adr/0002-async-cli-worker-for-ga-execution.md) |
| **Skalabilitas** | Skala kampus tunggal: puluhan pengguna konkuren (3 peran), 1–2 job GA aktif pada satu waktu; dataset D3 sintetis seluruh fakultas | [project_brief.md](./project_brief.md) |
| **Keamanan** | PDO *prepared statements* (`EMULATE_PREPARES = false`), allowlist identifier SQL dinamis, CSRF (`hash_equals`), escaping XSS terpusat, `password_hash`/`password_verify`, session hardening (`HttpOnly`, `Secure`, `SameSite`, strict mode, `session_regenerate_id`), RBAC server-side per record, upload/export di luar `public/`, `display_errors = Off` di produksi, HTTPS/SSL | [PHP_STANDART.md](./standarts/PHP_STANDART.md) |
| **Kualitas & Maintainability** | `declare(strict_types=1)`, PHPStan level 10, PER-CS (`php-cs-fixer`), PHPUnit, `composer audit`, satu kelas per file, constructor DI | [PHP_STANDART.md](./standarts/PHP_STANDART.md) |
| **Batasan Operasional** | Tim 2 pengembang, tenggat 23 April 2027 (4 bulan), VPS IDCloudHost Ubuntu 24.04 LTS (2 vCPU, 2 GB RAM, 20 GB Disk, swap 1–2 GB), lokal XAMPP | [project_brief.md](./project_brief.md) |

---

## 2. Arsitektur Tingkat Tinggi

### 2.1 Diagram Arsitektur Sistem

```mermaid
flowchart TD
    Browser["Browser (HTML5 + Tailwind v4 + Vanilla JS ES2025)"]
    Apache["Apache Web Server (HTTPS / mod_rewrite)"]
    Front["public/index.php (Front Controller)"]
    Router["Router (routes/web.php & routes/api.php)"]
    MW["Middleware (Session, CSRF, Auth, RBAC)"]
    Modules["Modul MVC (app/Modules/*)"]
    Core["Core Layer (Request, Response, View, Database, Security, ErrorHandler)"]
    Export["Export Adapters (PhpSpreadsheet / Dompdf)"]
    Storage["storage/ (exports & logs, di luar public/)"]
    DB[("MySQL Database (Master, Teaching Load, ga_jobs, Jadwal)")]
    Launcher["JobLauncher (Spawn proses PHP CLI)"]
    Worker["worker/ga_worker.php (PHP CLI Worker)"]
    GA["GA Engine (app/GA/ - Evaluator In-Memory)"]

    Browser -->|"HTTP/HTTPS + AJAX Polling"| Apache
    Apache --> Front
    Front --> Router
    Router --> MW
    MW --> Modules
    Modules --> Core
    Modules --> DB
    Modules --> Export
    Export --> Storage
    Storage -->|"Stream file via Controller terotorisasi"| Browser
    Modules -->|"Insert ga_jobs + trigger"| Launcher
    Launcher -.->|"Proses latar belakang OS"| Worker
    Worker -->|"Baca snapshot & tulis progres"| DB
    Worker --> GA
    GA -->|"Best-so-far + daftar konflik H"| Worker
```

### 2.2 Aliran Eksekusi Request Sinkron (MVC)

Selaras penuh dengan [PHP_STANDART.md](./standarts/PHP_STANDART.md), setiap HTTP request melewati jalur tunggal yang ketat:

```mermaid
flowchart LR
    A["public/index.php"] --> B["Router"]
    B --> C["Middleware"]
    C --> D["Controller"]
    D --> E["Service (opsional)"]
    E --> F["Repository"]
    F --> G[("MySQL (PDO)")]
    D --> H["View / JsonResponse"]
```

| Lapisan | Tanggung Jawab | Larangan Tegas |
| --- | --- | --- |
| **Front Controller** (`public/index.php`) | Bootstrap env, autoload PSR-4, error handler global, buat `Request`, jalankan `Router`, kirim `Response` | Tidak berisi logika domain atau query SQL |
| **Router** (`app/Core/Router.php`) | Mencocokkan metode HTTP & URI dari `routes/` ke handler modul dan daftar middleware | Tidak memetakan URL langsung ke nama file/kelas |
| **Middleware** (`app/Core/Middleware/*`) | Autentikasi, otorisasi peran (RBAC), validasi CSRF (`hash_equals`), header keamanan | Tidak memuat aturan bisnis spesifik modul |
| **Controller** | Membaca input via `Request`, validasi format, otorisasi per record, memanggil `Service` atau `Repository`, mengembalikan `View` atau `JsonResponse` | **Tidak ada SQL, tidak ada aturan bisnis kompleks** |
| **Service** | Aturan bisnis lintas entitas dan orkestrasi alur multi-langkah dalam transaksi DB (mis. `TeachingLoadWorkflowService`, `PreflightService`, `SchedulePublishService`) | Tidak membuat *pass-through service* yang sekadar meneruskan CRUD |
| **Repository** | Satu-satunya lapisan dengan SQL (PDO *prepared statements*, *allowlist* kolom sort/filter) | **Tidak mengakses HTTP, `$_SESSION`, atau menghasilkan HTML** |
| **View** | Template PHP murni untuk presentasi; seluruh output di-escape via helper tunggal `e()` (`htmlspecialchars(..., ENT_QUOTES \| ENT_SUBSTITUTE, 'UTF-8')`) | **Tidak ada query DB atau aturan bisnis** |

### 2.3 Diagram Urutan Eksekusi GA Asinkron ([ADR-0002](./adr/0002-async-cli-worker-for-ga-execution.md))

```mermaid
sequenceDiagram
    actor Op as Operator Akademik
    participant UI as Browser (Fetch API)
    participant Web as SchedulingController
    participant Pre as PreflightService
    participant DB as MySQL (ga_jobs)
    participant CLI as worker/ga_worker.php
    participant GA as GA Engine (In-Memory)

    Op->>UI: Klik "Generate Jadwal"
    UI->>Web: POST /schedules/generate (+ CSRF token)
    Web->>Pre: validate(semesterId, overrideNote)
    alt Ada blocker kritis (non-H11 / H11 tanpa override)
        Pre-->>Web: blocked + daftar masalah
        Web-->>UI: 422 JSON (rincian blocker)
    else Lolos (atau H11 di-override + log audit)
        Web->>DB: Cek tidak ada job running + INSERT ga_jobs (status='queued')
        Web->>CLI: Spawn proses CLI terpisah (jobId)
        Web-->>UI: 202 JSON { job_id, status: 'queued' }
        CLI->>DB: Atomic UPDATE status='running', started_at=NOW()
        CLI->>DB: Muat snapshot data & kelas Lock ke memori
        CLI->>GA: run(snapshot, params, seed)
        loop Setiap generasi / interval update
            GA-->>CLI: progress (gen, bestFitness, avgFitness, hardViolations)
            CLI->>DB: UPDATE ga_jobs progress
        end
        GA-->>CLI: Best-so-far + daftar konflik H + metrik S1-S5
        CLI->>DB: Transaksi: simpan schedules, schedule_items, schedule_conflicts, status='completed'
        loop Polling setiap 1-2 detik
            UI->>Web: GET /api/ga-jobs/{jobId}
            Web->>DB: SELECT status & progres
            Web-->>UI: JSON progres / hasil akhir
        end
        UI-->>Op: Tampilkan hasil (Feasible / Feasible with Warnings / Not Feasible)
    end
```

### 2.4 Diagram Status Domain Inti

```mermaid
stateDiagram-v2
    state "Siklus Teaching Load" as TL {
        [*] --> DraftTL: Pengelola Fakultas buat/edit
        DraftTL --> Diajukan: Ajukan (min. 1 baris lengkap)
        Diajukan --> DraftTL: Dikembalikan untuk revisi
        Diajukan --> Terverifikasi: Verifikasi Operator Akademik
    }

    state "Siklus Jadwal" as SCH {
        [*] --> DraftJadwal: Hasil GA / Edit manual
        DraftJadwal --> NotFeasible: H(s) > 0
        DraftJadwal --> FeasibleWithWarnings: H(s) = 0 dan S(s) > ambang
        DraftJadwal --> Feasible: H(s) = 0 dan S(s) <= ambang
        NotFeasible --> DraftJadwal: Edit manual / Lock + GA ulang
        FeasibleWithWarnings --> Dipublikasikan: Tinjau & Publikasikan
        Feasible --> Dipublikasikan: Publikasikan
        Dipublikasikan --> Dipublikasikan: Ekspor Excel SIU / PDF
    }
```

---

## 3. Desain Modular & Batas Modul

Untuk menjaga kode tetap **modular**, mudah diuji, dan tidak berubah menjadi *big ball of mud*, JADSTAR menerapkan **Modular Monolith** dengan aturan dependensi satu arah.

### 3.1 Peta Modul dan Ketergantungan

```mermaid
flowchart TD
    Core["Core (Infra MVC: Router, Request, Response, Session, Csrf, Db, View)"]
    Auth["Module: Auth"]
    Users["Module: Users"]
    Master["Module: MasterData"]
    TL["Module: TeachingLoad"]
    Cfg["Module: ConstraintConfig"]
    Pre["Module: Preflight"]
    Sched["Module: Scheduling"]
    Exp["Module: Export"]
    GA["app/GA (Pure PHP Domain Engine, tanpa HTTP/PDO)"]

    Auth --> Core
    Users --> Core
    Users --> Auth
    Master --> Core
    TL --> Core
    TL --> Master
    Cfg --> Core
    Pre --> Core
    Pre --> Master
    Pre --> TL
    Pre --> Cfg
    Sched --> Core
    Sched --> Master
    Sched --> TL
    Sched --> Cfg
    Sched --> Pre
    Sched --> GA
    Exp --> Core
    Exp --> Sched
    Exp --> TL
```

### 3.2 Aturan Batas Modul (*Boundary Rules*)

1. **Komunikasi antar modul melalui *public service/repository interface*** (bukan query langsung ke tabel milik modul lain kecuali query *read-model* laporan yang diisolasi di `Repository` modul `Scheduling`/`Export`).
2. **Isolasi mesin GA (`app/GA/`):** kelas di bawah `app/GA/` adalah PHP murni (*pure domain*). **Dilarang** mengimpor `PDO`, `Request`, `Session`, atau kelas `Core`. Seluruh input diberikan sebagai DTO `SchedulingSnapshot` yang dimuat satu kali oleh `worker/ga_worker.php` (maupun skrip CLI benchmark 90-run).
3. **Isolasi superglobal:** hanya `app/Core/Http/Request.php` dan `app/Core/Session/Session.php` yang boleh membaca `$_GET`, `$_POST`, `$_SERVER`, `$_FILES`, `$_COOKIE`, `$_SESSION`.
4. **Constructor Dependency Injection:** seluruh dependensi (Repository, Service, Logger, Config) dirakit oleh komposisi eksplisit di `app/Core/Container.php` (factory/registry ringan tanpa *service locator* global di dalam class bisnis).
5. **Satu modul tidak boleh memiliki dependensi siklik.** Misalnya, `MasterData` tidak boleh bergantung pada `TeachingLoad`; untuk pengecekan *referential guard* saat hapus data master, database *foreign key* (`ON DELETE RESTRICT`) + tangkapan `PDOException` SQLSTATE `23000` (atau interface `UsageChecker`) dipakai agar `MasterData` tetap bebas dependensi ke `TeachingLoad`.

---

## 4. Struktur Direktori Proyek

Struktur ini selaras dengan `PSR-4` (`App\` => `app/`), aturan `public/` sebagai satu-satunya web root pada [PHP_STANDART.md](./standarts/PHP_STANDART.md), serta pembagian fase di [jadstar_workflow.md](./skripsi/jadstar_workflow.md):

```text
jadstar/
├── app/
│   ├── Core/
│   │   ├── Config/            # EnvLoader, AppConfig (typed config DTO)
│   │   ├── Database/          # ConnectionFactory (PDO), TransactionManager
│   │   ├── Error/             # GlobalExceptionHandler, Logger (ke storage/logs)
│   │   ├── Http/              # Request, Response, JsonResponse, RedirectResponse
│   │   ├── Middleware/        # AuthMiddleware, RoleMiddleware, CsrfMiddleware, MiddlewareInterface
│   │   ├── Routing/           # Router, Route
│   │   ├── Security/          # Csrf, PasswordHasher, Escaper, Allowlist
│   │   ├── Session/           # Session (hardened wrapper)
│   │   ├── Validation/        # Validator, ValidationResult
│   │   ├── View/              # ViewRenderer (layout + partials + helper e())
│   │   └── Container.php      # Komposisi dependensi eksplisit
│   │
│   ├── Modules/
│   │   ├── Auth/              # Controllers/, Services/, Repositories/, Views/
│   │   ├── Users/             # CRUD & aktivasi akun (Admin)
│   │   ├── MasterData/        # Fakultas, Prodi, Semester, Kurikulum, MK, Dosen, Preferensi, Ruangan, Slot Waktu
│   │   ├── TeachingLoad/      # Builder interaktif, Grup Tandem, Kelas Non-Reguler, Total Load, Workflow status
│   │   ├── ConstraintConfig/  # Konfigurasi W_H, S1-S5, Ambang Peringatan, parameter GA
│   │   ├── Preflight/         # Validasi Pra-Jadwal & audit Override Beban Mengajar
│   │   ├── Scheduling/        # ga_jobs, JobLauncher, Polling API, Manual Edit, Lock, Gate Publikasi, Filter
│   │   └── Export/            # ExcelSiuExporter (PhpSpreadsheet), PdfScheduleExporter (Dompdf)
│   │
│   ├── GA/                    # Mesin GA murni (tanpa PDO/HTTP/Session)
│   │   ├── DTO/               # SchedulingSnapshot, Gene, ScheduleResult, ConflictDetail, GaParameters
│   │   ├── Operators/         # RandomInitializer, TournamentSelection, UniformCrossover, Mutator, Repairer
│   │   ├── Chromosome.php
│   │   ├── ConstraintEvaluator.php  # Indeks in-memory H1-H10 & S1-S5
│   │   ├── Engine.php         # Loop evolusi, Elitism, best-so-far, terminasi, determinisme seed
│   │   └── StatusClassifier.php     # Feasible / Feasible with Warnings / Not Feasible
│   │
│   └── Views/
│       ├── layouts/           # app.php (shell responsif + sidebar per peran), auth.php
│       └── components/        # modal, toast, alert, pagination, badge status
│
├── config/                    # app.php, database.php, ga.php, security.php
├── database/
│   ├── migrations/            # Skema SQL berurutan (0001_...sql dst.)
│   └── seeders/               # Seeder peran/admin, Pola Sesi, Slot Waktu, sheet RUANGAN FILKOM, D3 sintetis
├── docs/                      # ARCHITECTURE.md, SPEC.md, prd-srs.md, GLOSSARY.md, adr/, standarts/
├── public/                    # SATU-SATUNYA web-accessible directory
│   ├── .htaccess
│   ├── index.php              # Front Controller
│   └── assets/
│       ├── css/app.css        # Output build Tailwind CSS v4 CLI
│       └── js/                # Vanilla JS ES2025 per fitur (teaching-load.js, ga-polling.js, schedule-editor.js)
├── routes/
│   ├── web.php                # Rute halaman HTML + POST aksi form
│   └── api.php                # Endpoint AJAX/JSON (polling GA, cek konflik real-time, hitung Total Load)
├── src/
│   └── input.css              # Sumber Tailwind CSS v4
├── storage/                   # Di luar public/ (tidak bisa diakses langsung dari web)
│   ├── exports/               # Berkas sementara Excel SIU & PDF
│   └── logs/                  # Log aplikasi, error global, log worker GA, log benchmark
├── tests/
│   ├── Unit/                  # Uji Core, Validator, Preflight, GA Engine & Evaluator
│   ├── Integration/           # Uji Repository & alur transaksi MySQL
│   └── Cli/                   # ga_smoke.php & benchmark_90_run.php
├── worker/
│   └── ga_worker.php          # Entrypoint PHP CLI worker latar belakang
├── composer.json              # Autoload PSR-4 + PhpSpreadsheet, Dompdf + dev tools (PHPStan, PHPUnit, CS-Fixer)
└── package.json               # Build Tailwind CSS v4 CLI
```

> **Catatan Konvensi Modul:** setiap modul di `app/Modules/<NamaModul>/` memiliki struktur internal yang seragam (`Controllers/`, `Services/` bila ada aturan bisnis multi-langkah, `Repositories/`, `Views/`, dan `DTO/` jika diperlukan). Modul sederhana tidak perlu dipaksakan memiliki `Service` *pass-through*.

---

## 5. Arsitektur Data (Target Logical Schema — Fase P1)

Skema berikut adalah rancangan konseptual untuk diimplementasikan ke file migrasi `database/migrations/` pada Fase P1. Seluruh nama tabel dan kolom menggunakan `snake_case` sesuai [PHP_STANDART.md](./standarts/PHP_STANDART.md).

```mermaid
erDiagram
    USERS ||--o{ PREFLIGHT_OVERRIDES : creates
    USERS ||--o{ GA_JOBS : triggers
    FACULTIES ||--o{ USERS : scopes
    FACULTIES ||--o{ STUDY_PROGRAMS : contains
    FACULTIES ||--o{ TEACHING_LOADS : owns
    STUDY_PROGRAMS ||--o{ CURRICULA : defines
    CURRICULA ||--o{ COURSES : includes
    SEMESTERS ||--o{ TEACHING_LOADS : targets
    LECTURER_CATEGORIES ||--o{ LECTURERS : categorizes
    LECTURERS ||--o{ LECTURER_PREFERENCES : prefers
    LECTURERS ||--o{ TEACHING_LOADS : teaches
    ROOM_TYPES ||--o{ ROOMS : classifies
    ROOM_TYPES ||--o{ TEACHING_LOADS : requires
    ROOMS ||--o{ ROOM_BLOCKS : blocked_in
    TIMESLOTS ||--o{ ROOM_BLOCKS : during
    TANDEM_GROUPS ||--o{ TEACHING_LOADS : groups
    COURSES ||--o{ TEACHING_LOADS : offered_as
    CONSTRAINT_CONFIGS ||--o{ GA_JOBS : configures
    SEMESTERS ||--o{ GA_JOBS : schedules
    GA_JOBS ||--o| SCHEDULES : produces
    SCHEDULES ||--o{ SCHEDULE_ITEMS : contains
    TEACHING_LOADS ||--o{ SCHEDULE_ITEMS : assigned_to
    ROOMS ||--o{ SCHEDULE_ITEMS : hosts
    TIMESLOTS ||--o{ SCHEDULE_ITEMS : occupies
    SCHEDULES ||--o{ SCHEDULE_CONFLICTS : records
```

### Tabel Inti & Aturan Integritas Penting

| Kelompok | Tabel Utama | Aturan Desain Kunci |
| --- | --- | --- |
| **Akses** | `users` | `role` allowlist (`admin`, `academic_operator`, `faculty_manager`), `faculty_id` nullable (wajib bagi **Pengelola Fakultas** untuk otorisasi per fakultas), `password_hash`, `is_active` |
| **Master Akademik** | `faculties`, `study_programs`, `semesters`, `curricula`, `courses` | Kode unik (`UNIQUE`), semester mendukung `0–9+`/nullable, `ON DELETE RESTRICT` agar data yang dipakai **Teaching Load** tidak terhapus |
| **Dosen & Beban** | `lecturer_categories`, `lecturers`, `lecturer_preferences` | `Ket. Dosen` baku (`Indeks`, `Tetap non-indeks`, `Staf`) + `max_load_default`; `lecturers` menyimpan `max_load_override`, `catatan_load`, `is_placeholder`; batas efektif = `COALESCE(max_load_override, max_load_default)` |
| **Ruangan & Waktu** | `room_types`, `rooms`, `room_blocks`, `timeslots` | `capacity > 0`, `room_blocks` untuk evaluator H7, `timeslots` memuat jam mulai/selesai resmi termasuk jeda persiapan/absensi 10 menit dan `duration_minutes` (60/90/120/150) |
| **Teaching Load** | `teaching_load_submissions`, `tandem_groups`, `teaching_loads`, `session_patterns` | Status pengajuan per fakultas+semester (**Draft Teaching Load** / **Diajukan** / **Terverifikasi**); `tandem_group_id` nullable untuk **Grup Tandem**; `perlu_dijadwalkan` boolean (default `false` untuk **Kelas Non-Reguler**); `estimasi_peserta >= 0` |
| **Pra-Jadwal & GA** | `constraint_configs`, `preflight_overrides`, `ga_jobs` | `ga_jobs` menyimpan `status` (`queued`, `running`, `completed`, `failed`, `cancelled`), `seed`, `params_json`, `current_generation`, `max_generations`, `best_fitness`, `hard_violations`, `soft_penalty`, `worker_pid`, `heartbeat_at`, `started_at`, `finished_at`, `error_message` |
| **Hasil Jadwal** | `schedules`, `schedule_items`, `schedule_conflicts` | `schedules.status` (`feasible`, `feasible_with_warnings`, `not_feasible`) + `publication_status` (`draft`, `published`); `schedule_items.is_locked` untuk **Penguncian Kelas (Lock)**; indeks pada `(schedule_id, room_id, timeslot_id)` dan `(schedule_id, teaching_load_id)` untuk filter cepat & cek konflik |

> **Perhatian:** Untuk kelas dengan lebih dari 1 pertemuan per minggu (mis. 3 SKS = `2×1,5 jam`), setiap sesi disimpan sebagai baris `schedule_items` terhubung ke `teaching_load_id` yang sama, sementara di dalam GA seluruh sesinya tetap diperlakukan sebagai satu gen agar pewarisan dan **Lock** konsisten.

---

## 6. Rancangan Mesin Genetic Algorithm (In-Memory)

| Komponen | Desain |
| --- | --- |
| **Snapshot Input** | `SchedulingSnapshot` memuat seluruh kelas `Terverifikasi` lintas fakultas dengan `perlu_dijadwalkan = true`, grup **Grup Tandem** digabung menjadi 1 unit gen, ruangan aktif + blokir H7, **Slot Waktu** aktif + **Pola Sesi**, **Preferensi Dosen**, serta gen berstatus **Lock** (`is_locked = true`) |
| **Evaluasi Cepat** | `ConstraintEvaluator` membangun peta indeks in-memory (`room × timeslot`, `lecturer × timeslot`, `tandem_group`) — **nol query MySQL** di dalam loop evolusi |
| **Fungsi Objektif** | `f(s) = W_H * H(s) + S(s)` (`W_H = 10` awal), `Fitness(s) = 1 / (1 + f(s))`; normalisasi `S1–S5 ∈ [0,1]` sesuai [SPEC.md](./SPEC.md) |
| **Determinisme Seed** | Semua pengacakan melalui PRNG ter-seed (`Random\Randomizer` dengan `Engine\Mt19937` di PHP 8.2+ — hindari `mt_rand()` global) agar *seed* sama menghasilkan hasil identik pada benchmark 90-run |
| **Perlindungan Lock** | Gen berstatus **Lock** dibekukan pada `RandomInitializer`, `UniformCrossover`, `Mutator`, dan `Repairer` |
| **Laporan Progres** | Worker memperbarui `ga_jobs` setiap generasi (atau di-throttle tiap N ms untuk populasi besar agar mengurangi write I/O MySQL) serta mencatat `heartbeat_at` |

---

## 7. Keputusan Arsitektur (ADR) & Evaluasi Teknologi

### 7.1 Indeks ADR

| ADR | Keputusan | Trade-off Utama |
| --- | --- | --- |
| [ADR-0001](./adr/0001-excel-bridge-instead-of-siu-integration.md) | **Teaching Load** interaktif di web + **Ekspor Excel Berformat SIU** (tanpa integrasi SIU & tanpa impor Excel) | Mengurangi kompleksitas parsing & mencegah data kotor sejak awal, namun input akhir ke **SIU (Sistem Informasi Unklab)** tetap semi-otomatis |
| [ADR-0002](./adr/0002-async-cli-worker-for-ga-execution.md) | Eksekusi GA asinkron via **PHP CLI worker** + tabel `ga_jobs` + polling Fetch API | Bebas HTTP timeout & tanpa broker Redis/RabbitMQ, namun memerlukan spawn proses lintas OS & pemulihan *stale job* |
| [ADR-0003](./adr/0003-preflight-check-and-draft-not-feasible.md) | **Validasi Pra-Jadwal** + simpan **Not Feasible** sebagai **Draft Jadwal** dengan blokir publikasi | Menyelamatkan hasil komputasi *best-so-far* sambil menjaga integritas jadwal terpublikasi (`H(s) = 0`) |
| [ADR-0004](./adr/0004-modular-custom-php-mvc.md) | **Modular Monolith** dengan **custom PHP MVC** tanpa framework eksternal | Ringan, transparan, dan patuh `PHP_STANDART.md`, namun komponen inti dibangun & diuji sendiri |
| [ADR-0005](./adr/0005-tailwind-vanilla-js-no-bootstrap-jquery.md) | **Tailwind CSS v4 CLI** + **Vanilla JS ES2025** (hapus Bootstrap 5 & jQuery 3.0.0) | Menghindari konflik CSS & CVE XSS jQuery lawas, namun komponen UI reusable dibuat sebagai partial PHP + JS kecil |
| [ADR-0006](./adr/0006-offsite-encrypted-backup-strategy.md) | Backup database terpisah terenkripsi **`age`** ke **Google Drive via `rclone`** + salinan lokal berkala | Otomatis, terpisah dari VPS IDCloudHost & terenkripsi asimetris, namun belum memiliki *object lock* penuh seperti S3/R2/B2 |

### 7.2 Rekomendasi Teknologi & Rasional

| Lapisan | Pilihan | Alternatif yang Dievaluasi | Rasional |
| --- | --- | --- | --- |
| **Backend Web & CLI** | PHP (custom MVC, PSR-4 Composer) | Laravel, CodeIgniter 4 | Ringan untuk VPS 2 GB RAM, kontrol penuh pada worker CLI & lapisan keamanan, sesuai [PHP_STANDART.md](./standarts/PHP_STANDART.md) |
| **Database** | MySQL (InnoDB, `utf8mb4`, PDO) | PostgreSQL, SQLite, MongoDB | Relasional ACID untuk transaksi **Teaching Load**/jadwal, tersedia bawaan di XAMPP & mudah dioperasikan di VPS; skema tabel sangat terstruktur |
| **Async Job Queue** | Tabel `ga_jobs` di MySQL + PHP CLI worker | Redis/RabbitMQ, HTTP sinkron | Throughput sangat rendah (1–2 run paralel); nol komponen infra tambahan |
| **Frontend** | HTML5 + Tailwind CSS v4 CLI + Vanilla JS ES2025 | Bootstrap 5 + jQuery 3.0.0, React/Vue | Zero CVE jQuery, bundle kecil, cocok untuk aplikasi server-rendered |
| **Ekspor** | PhpSpreadsheet (XLSX) & Dompdf (PDF) | CSV mentah, headless Chromium | XLSX mempertahankan struktur kolom **Teaching Load** / SIU; Dompdf ringan dibanding Chromium di RAM 2 GB |
| **Web Server** | Apache 2.4 (`mod_rewrite`, HTTPS/SSL) | Nginx + PHP-FPM | Konsisten antara XAMPP lokal dan VPS produksi; `.htaccess` mengunci akses hanya ke `public/` |
| **Backup Off-Site** | `mysqldump` + `gzip` + `age` + `rclone` (Google Drive) | Backup lokal di VPS saja, `gpg`, Cloudflare R2/B2 | Sesuai [ADR-0006](./adr/0006-offsite-encrypted-backup-strategy.md): terpisah dari VPS, enkripsi asimetris tanpa *keyring* rumit, praktis untuk skala skripsi |

---

## 8. Pertimbangan Keamanan

Seluruh kontrol keamanan mengikuti [PHP_STANDART.md](./standarts/PHP_STANDART.md):

1. **Akses Web Root:** Apache `DocumentRoot` diarahkan ke `public/`. File `.env`, `app/`, `config/`, `database/`, `worker/`, `vendor/`, dan `storage/` berada di luar web root.
2. **SQL Injection:** 100% nilai query memakai PDO *prepared statements* (`PDO::ATTR_EMULATE_PREPARES => false`, `PDO::ERRMODE_EXCEPTION`). Nama kolom, tabel, atau arah `ORDER BY` dinamis wajib melewati `Allowlist`.
3. **XSS:** Semua output HTML di View melewati helper terpusat `e()`; konteks atribut URL dan payload JSON/JS di-encode sesuai konteks (`urlencode`, `json_encode` dengan flag aman).
4. **CSRF & Metode HTTP:** Token CSRF per sesi wajib pada setiap request yang mengubah state (`POST`/`PUT`/`PATCH`/`DELETE`), dibandingkan dengan `hash_equals()`. Perubahan state tidak pernah memakai `GET`.
5. **Autentikasi & Sesi:** Password memakai `password_hash()` / `password_verify()`; cookie sesi diset `HttpOnly`, `Secure` (di produksi HTTPS), `SameSite=Lax` (atau `Strict`), `use_strict_mode=1`, dan `session_regenerate_id(true)` setelah login sukses. Akun `is_active = 0` langsung ditolak saat login dan saat validasi sesi.
6. **Otorisasi Per Record:** Selain `RoleMiddleware`, setiap controller/service memeriksa kepemilikan data — contohnya **Pengelola Fakultas** hanya dapat membaca/mengubah **Teaching Load** milik `faculty_id`-nya sendiri dan tidak dapat mengedit data yang sudah berstatus **Diajukan** atau **Terverifikasi**.
7. **Keamanan Ekspor & File:** File hasil **Ekspor Excel Berformat SIU** dan PDF disimpan sementara di `storage/exports/` dengan nama acak yang di-generate server, lalu dikirim melalui controller terotorisasi (`Content-Disposition: attachment` + `X-Content-Type-Options: nosniff`).
8. **Secrets & Error Handling:** Seluruh kredensial berasal dari `.env` (tidak di-commit). Di produksi, `display_errors = Off`; `GlobalExceptionHandler` mencatat detail exception ke `storage/logs/` dan mengembalikan pesan aman ke pengguna.
9. **Backup Terpisah & Enkripsi (OWASP):** Mengikuti [ADR-0006](./adr/0006-offsite-encrypted-backup-strategy.md), dump database dikompres dan dienkripsi secara asimetris dengan **`age`** (VPS hanya menyimpan *public key*, *private key* disimpan di luar VPS), diunggah ke akun **Google Drive khusus backup** via `rclone`, staging di `/var/backups/jadstar/` (`chmod 700`) dihapus setelah verifikasi ukuran, dan disalin berkala ke lokal.

---

## 9. Mode Kegagalan, Kompleksitas Operasional & Mitigasi

| Skenario Kegagalan | Dampak | Strategi Mitigasi |
| --- | --- | --- |
| **Worker PHP CLI crash / mati mendadak (OOM di VPS 2 GB)** | Job `ga_jobs` terjebak di `status = 'running'` selamanya | Worker mencatat `heartbeat_at` & menjalankan `register_shutdown_function()` untuk menandai `failed`. Endpoint polling memeriksa *stale job* (tanpa heartbeat melewati ambang, mis. 120 detik) dan menandainya `failed` dengan pesan error jelas; siapkan swap 1–2 GB di VPS |
| **Dua klik "Generate Jadwal" bersamaan** | Dua proses GA berebut CPU/RAM 2 vCPU dan menimpa hasil | Transaksi DB saat membuat job memastikan maksimal 1 job `queued`/`running` aktif per semester (bisa dikunci dengan `SELECT ... FOR UPDATE` / constraint logika). Tombol UI dinonaktifkan selama job berjalan |
| **Koneksi DB gagal saat worker berjalan** | Kehilangan progres / hasil parsial | Penyimpanan hasil akhir dibungkus dalam satu transaksi DB atomik; kegagalan transaksi me-rollback tanpa merusak jadwal lama atau **Teaching Load** |
| **Data tidak layak / H11 dilanggar** | GA tidak mungkin menemukan solusi valid | **Validasi Pra-Jadwal** menahan *blocker* kritis sebelum membuat `ga_jobs`; **Override Beban Mengajar** hanya untuk H11 dan wajib mencatat alasan + user + waktu di `preflight_overrides` |
| **Ekspor Excel/PDF kehabisan memori pada D3** | Gagal mengunduh laporan | Gunakan batas `memory_limit` CLI/export terukur, bersihkan file ekspor lama secara berkala di `storage/exports/`, dan blokir ekspor resmi bila `H(s) > 0` |
| **Beda perilaku spawn proses Windows vs Linux** | Worker gagal jalan saat pindah dari XAMPP ke VPS | Abstraksikan pemanggilan proses di `JobLauncher` (Windows: `start /B` via `proc_open`/`popen` tanpa blokir; Linux: `nohup ... > log 2>&1 &`), pakai `PHP_CLI_BINARY` dari `.env` dengan `escapeshellarg()`, dan uji di kedua OS |
| **Kehilangan data di VPS tunggal** | Kehilangan master / **Teaching Load** / jadwal | Strategi backup terpisah terenkripsi ([ADR-0006](./adr/0006-offsite-encrypted-backup-strategy.md)): `scripts/backup_db.sh` via cron harian (`mysqldump` → `gzip` → enkripsi **`age`** public key → unggah **Google Drive via `rclone`** → verifikasi ukuran & hapus staging VPS), retensi 30 hari, salinan lokal mingguan/pra-milestone, serta uji *restore drill* berkala dengan `scripts/restore_db.sh` |

---

## 10. Strategi Evolusi & Skalabilitas

Tanpa *over-engineering* untuk skala saat ini:

- **Saat ini (MVP / Skripsi — 1 VPS 2 vCPU, 2 GB RAM):** Satu instance Apache + PHP, satu worker GA aktif pada satu waktu, satu database MySQL InnoDB, file log & ekspor lokal.
- **Jika beban meningkat di masa depan (multi-semester paralel / banyak kampus):**
  1. Pisahkan `worker/ga_worker.php` ke server/container komputasi khusus — karena `app/GA/` sudah PHP murni dan berkomunikasi hanya lewat `ga_jobs`, pemisahan tidak memerlukan penulisan ulang mesin GA.
  2. Jika polling beberapa pengguna meningkat tajam, tambahkan antrean broker (mis. Redis) menggantikan polling tabel `ga_jobs` di balik interface `JobDispatcher`.
  3. Tambahkan *read replica* atau *query caching* untuk tampilan jadwal publik saat diakses massal oleh mahasiswa (di luar cakupan saat ini).

---

## 11. Risiko & Diskrepansi Dokumen yang Perlu Diselaraskan

Pemeriksaan lintas dokumen repositori menemukan beberapa ketidakselarasan yang **harus** diselaraskan sebelum Fase P2 dimulai:

| Item | Temuan Saat Ini | Rekomendasi Tindak Lanjut |
| --- | --- | --- |
| **Versi PHP, XAMPP & Apache (telah diselaraskan)** | Seluruh dokumen kini selaras dengan lingkungan lokal: **`PHP 8.2.37`** (`"php": "~8.2.0"` di [PHP_STANDART.md](./standarts/PHP_STANDART.md)), **`XAMPP 8.2.37`**, dan **`Apache 2.4.72`**. | Pastikan versi PHP pada VPS Ubuntu 24.04 mendukung `~8.2.0` (atau perbarui bersama seluruh dokumen jika nanti upgrade). |
| **Default GA di `.env.example` (telah diselaraskan)** | `.env.example` kini memakai `GA_DEFAULT_POPULATION=30` (nilai tengah preset uji `15, 30, 60`) dan `GA_DEFAULT_GENERATIONS=100` (batas generasi awal) selaras dengan [SPEC.md](./SPEC.md). | Evaluasi kembali nilai default setelah benchmark 90-run pada Fase P6. |
| **Tooling Composer belum terverifikasi** | `composer.json` dan `vendor/` belum ada di root repositori (saat ini baru ada `package.json` Tailwind CSS v4 dan `public/index.php` smoke test). | Inisialisasi `composer.json` (PSR-4 `App\` => `app/`, PhpSpreadsheet, Dompdf, plus PHPStan, PHP-CS-Fixer, PHPUnit) pada transisi P0 → P1/P2. |
| **Dukungan PHP CLI worker di VPS IDCloudHost** | Dicatat sebagai item verifikasi saat setup VPS pada [SPEC.md](./SPEC.md). | Uji `php -v` dan eksekusi background process (`exec`/`proc_open` tidak masuk `disable_functions`) saat provisioning VPS. |
| **Data ruangan terbaru & D3** | Memakai sheet `RUANGAN` dari `FILKOM_Teaching_Load.xlsx` sebagai seeder awal dan dataset D3 sintetis. | Ungkap transparan pada dokumentasi & laporan skripsi; sediakan seeder terpisah agar mudah diperbarui saat data resmi tersedia. |

---

## 12. Pemetaan Arsitektur ke Tahap Implementasi

| Fase ([jadstar_workflow.md](./skripsi/jadstar_workflow.md)) | Komponen Arsitektur yang Dibangun |
| --- | --- |
| **P1 — Desain DB & Kontrak** | `database/migrations/*`, `database/seeders/*`, kontrak endpoint `routes/api.php`, spesifikasi matematis `app/GA/` |
| **P2 — Core Platform, Auth & Master** | `app/Core/*`, `composer.json` (PSR-4), `app/Modules/Auth`, `app/Modules/Users`, `app/Modules/MasterData`, `app/Views/layouts/*` |
| **P3 — Teaching Load Interaktif** | `app/Modules/TeachingLoad`, JS modul `teaching-load.js` (hitung **Total Load** & peringatan H11 via Fetch API) |
| **P4 — Constraint, Preflight & GA Core** | `app/Modules/ConstraintConfig`, `app/Modules/Preflight`, `app/GA/*`, `tests/Cli/ga_smoke.php` |
| **P5 — Worker, UI Jadwal, Lock & Ekspor** | `worker/ga_worker.php`, `app/Modules/Scheduling` (`JobLauncher`, polling, manual edit, **Lock**, publikasi), `app/Modules/Export` |
| **P6 — Testing, UAT & Benchmark 90-Run** | `tests/Unit/*`, `tests/Integration/*`, `tests/Cli/benchmark_90_run.php`, audit keamanan, Black Box & UAT |
| **P7 — Deploy VPS & Hardening** | Provisioning Apache/HTTPS/PHP CLI/swap, `.env` produksi (`display_errors=Off`), cron `scripts/backup_db.sh` (`age` + `rclone` Google Drive) & uji restore, rotasi log |
