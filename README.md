# JADSTAR

Sistem penjadwalan perkuliahan berbasis web menggunakan pola **Modular Monolith** dengan **custom PHP MVC** (tanpa framework eksternal) dan **PHP CLI Worker asinkron** untuk eksekusi *Genetic Algorithm* (GA).

> Untuk menghindari duplikasi, detail kebutuhan, arsitektur, istilah domain, dan standar kode dijaga pada dokumen sumber masing-masing di bawah direktori `docs/`.

## Status Saat Ini
- Kerangka direktori proyek sudah dibuat sesuai [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).
- `public/index.php` masih berupa halaman *smoke test* koneksi PHP & PDO MySQL.
- `composer.json` dan implementasi modul aplikasi belum diinisialisasi.

## Stack & Lingkungan Lokal
- **Backend Web & CLI:** PHP `8.2.37` (target `"php": "~8.2.0"`), custom MVC, PSR-4 (`App\` => `app/`)
- **Database:** MySQL (InnoDB, `utf8mb4`, PDO *prepared statements*)
- **Frontend:** HTML5 + Tailwind CSS v4 CLI + Vanilla JS ES2025 (tanpa Bootstrap / jQuery)
- **Web Server / Lokal:** XAMPP `8.2.37`, Apache `2.4.72` (`mod_rewrite`)
- **Ekspor (direncanakan):** PhpSpreadsheet (XLSX) & Dompdf (PDF)

## Struktur Direktori Utama
- `app/` — `Core/`, `Modules/`, `GA/`, dan `Views/`
- `config/` — berkas konfigurasi aplikasi, database, GA, dan keamanan
- `database/` — `migrations/` dan `seeders/`
- `docs/` — dokumentasi proyek, ADR, dan standar pengkodean
- `public/` — satu-satunya direktori yang dapat diakses web (`index.php`, `.htaccess`, `assets/`)
- `routes/` — definisi rute `web.php` dan `api.php`
- `src/` — sumber Tailwind CSS (`input.css`)
- `storage/` — berkas ekspor dan log di luar `public/` (`exports/`, `logs/`)
- `tests/` — `Unit/`, `Integration/`, dan `Cli/`
- `worker/` — entrypoint PHP CLI worker GA latar belakang

Rincian lengkap struktur direktori tersedia di [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md#4-struktur-direktori-proyek).

## Setup Lokal Ringkas
1. Salin `.env.example` menjadi `.env` dan sesuaikan kredensial MySQL serta parameter lokal.
2. Instal dependensi Tailwind CSS CLI (jika belum ada):
   ```bash
   npm install
   ```
3. Jalankan build Tailwind CSS sesuai skrip pada `package.json`.
4. Arahkan web root Apache ke `public/` (atau akses melalui konfigurasi virtual host / XAMPP lokal).

## Peta Dokumentasi
- [docs/project_brief.md](docs/project_brief.md) — ringkasan proyek, ruang lingkup, jadwal, dan batasan
- [docs/SPEC.md](docs/SPEC.md) — spesifikasi fungsional, kriteria penerimaan, dan target NFR/GA
- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) — desain arsitektur, batas modul, struktur direktori, dan rancangan data
- [docs/database/design.md](docs/database/design.md) — desain skema database fisik (MySQL 8.0 / MariaDB 10.11), relasi, query utama, seed, dan urutan migrasi
- [docs/GLOSSARY.md](docs/GLOSSARY.md) — istilah domain kanonis, peran, status, dan daftar `_Avoid_`
- [docs/prd-srs.md](docs/prd-srs.md) — dokumen PRD & SRS terlacak ke `docs/fakta.json`
- [docs/standarts/PHP_STANDART.md](docs/standarts/PHP_STANDART.md) — standar kode, arsitektur MVC, keamanan, dan kualitas PHP
- [docs/adr/](docs/adr/) — catatan keputusan arsitektur (ADR-0001 s.d. ADR-0005)
- [AGENTS.md](AGENTS.md) — aturan bahasa, sinkronisasi dokumentasi, dan alur Git/GitHub
