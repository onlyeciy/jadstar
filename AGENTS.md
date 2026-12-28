# Instruksi Agen — JADSTAR

## Bahasa & konvensi umum
- Tulis seluruh dokumentasi baru maupun pembaruan dokumentasi dalam **Bahasa Indonesia**, kecuali nama identifier kode, istilah teknis/kanonis dari `docs/GLOSSARY.md`, dan kutipan asli dokumen sumber (termasuk `docs/standarts/PHP_STANDART.md`).
- Jaga setiap fakta pada satu sumber kebenaran (*single source of truth*); hindari menyalin isi dokumen panjang antar file.
- Setiap fungsi, method, atau closure baru maupun yang diubah wajib memiliki komentar singkat (PHPDoc/komentar baris) dalam **Bahasa Indonesia** yang menjelaskan tujuan/alasannya (*why, not what*, selaras dengan `docs/standarts/PHP_STANDART.md`) agar kode mudah dipahami dan direview.

## Context pointers
- **Standar kode & keamanan PHP** (setiap tugas PHP, SQL, routing, view, atau `.env`): baca `docs/standarts/PHP_STANDART.md`.
- **Pembaruan PRD / SRS** (setiap kali `docs/prd-srs.md` atau `docs/fakta.json` disentuh): baca `.agents/skills/prd-srs/SKILL.md`.
- **Penyusunan / revisi spesifikasi** (setiap kali `docs/SPEC.md` disusun atau direvisi): baca `.agents/skills/spec/SKILL.md`.

## Alur sinkronisasi dokumentasi
Setiap kali sebuah dokumen diubah, perbarui dokumen lain yang terhubung mengikuti urutan berikut:

1. **Tetapkan sumber kebenaran** dan terapkan perubahan terlebih dahulu di sana:
   - `docs/GLOSSARY.md`: istilah domain kanonis, peran, status, dan daftar `_Avoid_`.
   - `docs/adr/*.md`: keputusan arsitektur dan ruang lingkup (hanya status `Accepted` yang mengikat; `Proposed`/`Rejected` tidak mengikat).
   - `docs/project_brief.md`: ringkasan proyek, ruang lingkup, metadata, jadwal, batasan, dan rancangan GA tingkat tinggi.
   - `docs/SPEC.md`: problem statement, solusi, user stories, kriteria penerimaan FR, dan target NFR/GA.
   - `docs/standarts/PHP_STANDART.md`: lapisan MVC PHP, konvensi penamaan, keamanan, dan kualitas kode.
   - `.env.example`: nilai default konfigurasi runtime dan GA.
   - `docs/ARCHITECTURE.md`: arsitektur teknis, diagram, batas modul, dan rancangan data.
   - `docs/fakta.json` + `docs/prd-srs.md`: keluaran turunan berbasis sumber (ubah melalui dokumen sumber, bukan langsung mengarang di sini).
   - `README.md`: ringkasan proyek tingkat atas, daftar dokumen utama, teknologi/lingkungan, struktur direktori tingkat atas, dan panduan setup ringkas (keluaran turunan; jangan menyalin isi dokumen panjang).

2. **Propagaikan ke dokumen terhubung** sesuai matriks:
   - `docs/GLOSSARY.md` → `docs/project_brief.md`, `docs/SPEC.md`, `docs/ARCHITECTURE.md`, `docs/fakta.json` → `docs/prd-srs.md`, dan dokumen lokal `docs/skripsi/`.
   - `docs/adr/*.md` (`Accepted`) → `docs/project_brief.md`, `docs/SPEC.md`, `docs/ARCHITECTURE.md`, `docs/standarts/PHP_STANDART.md` (jika menyangkut stack/aturan kode), `docs/fakta.json` → `docs/prd-srs.md`, dan dokumen lokal `docs/skripsi/`.
   - `docs/project_brief.md` → `docs/SPEC.md`, `docs/ARCHITECTURE.md`, `docs/fakta.json` → `docs/prd-srs.md`, dan dokumen lokal `docs/skripsi/`.
   - `docs/SPEC.md` → `docs/ARCHITECTURE.md`, `.env.example` (jika nilai default berubah), `docs/fakta.json` → `docs/prd-srs.md`, dan dokumen lokal `docs/skripsi/`.
   - `docs/standarts/PHP_STANDART.md` → `docs/ARCHITECTURE.md`, `docs/adr/*.md` terkait.
   - `.env.example` ↔ `docs/ARCHITECTURE.md`, `docs/SPEC.md`.
   - `docs/ARCHITECTURE.md` → periksa balik ke `docs/SPEC.md`, `docs/adr/*.md`, dan `docs/standarts/PHP_STANDART.md`. Jika muncul keputusan baru atau kontradiksi terhadap dokumen sumber, laporkan kepada pengguna dan usulkan ADR atau pembaruan sumber sebelum mengubah kebutuhan.
   - **Setiap perubahan dokumen, struktur direktori, stack, atau langkah setup** → selalu perbarui `README.md` agar ringkasan proyek, tautan dokumen, teknologi, struktur direktori, dan status pengembangan tetap akurat.
   - **Dokumen lokal `docs/skripsi/`** (`jadstar_workflow.md`, `review_skripsi.md`): perbarui secara lokal bila terdampak, tetap abaikan dari Git (`git add` / commit / push) karena tercatat di `.gitignore`.

3. **Jaga keterlacakan `docs/prd-srs.md`:**
   - Perbarui `docs/fakta.json` dengan kutipan persis (*verbatim*) dari file sumber yang berubah, lalu selaraskan baris bertanda `[Fxxx]` di `docs/prd-srs.md`.
   - Tandai konflik antar sumber sebagai `KON-xx` dan informasi yang belum ada sebagai `TBD-xx` — jangan menebak angka atau kebutuhan.
   - Jalankan validasi keterlacakan:
     `python .agents/skills/prd-srs/scripts/validasi.py --sumber docs --fakta docs/fakta.json docs/prd-srs.md`
   - Bila `python` tidak tersedia di `PATH`, verifikasi kesesuaian kutipan `docs/fakta.json` terhadap file sumber secara manual/skrip alternatif dan laporkan bahwa `validasi.py` tidak dapat dijalankan.

4. **Kriteria selesai sinkronisasi:**
   - Seluruh dokumen hilir pada baris matriks yang terpicu sudah diperiksa dan diperbarui atau dikonfirmasi tidak terdampak.
   - `README.md` sudah diperbarui atau dikonfirmasi tetap akurat terhadap perubahan terbaru.
   - Tidak ada istilah `_Avoid_` dari `docs/GLOSSARY.md` yang baru ditambahkan pada narasi yang disentuh (ganti dengan istilah kanonis bila sedang menyunting bagian terkait).
   - Validasi `validasi.py` lulus tanpa error, atau kegagalan/ketidakselarasan yang tersisa (mis. beda versi PHP atau default `.env.example`) dilaporkan eksplisit.

## Alur Git & GitHub (wajib persetujuan)
- Remote: `origin` → `https://github.com/onlyeciy/jadstar.git`.
- Target push **untuk dokumentasi**: branch `main` (aturan branching untuk implementasi kode akan ditetapkan terpisah).
- **Wajib minta persetujuan eksplisit** sebelum menjalankan `git add`, `git commit`, atau `git push`.

1. **Siapkan ringkasan & berhenti sebelum commit:**
   - Periksa `git status` dan `git diff` (serta daftar file untracked baru).
   - Sajikan: daftar file yang berubah/baru, file lokal yang ikut disinkronkan namun **tidak** di-stage (mis. `docs/skripsi/*`), hasil validasi (`validasi.py`), konflik/catatan tersisa, branch tujuan (`main`), dan **usulan pesan commit**.
   - Format pesan commit (**Conventional Commits**, subjek dan body dalam **Bahasa Indonesia**):
     - `<type>(<scope>): <ringkasan imperatif huruf kecil dalam Bahasa Indonesia>` (maks. 72 karakter).
     - Tipe: `docs`, `feat`, `fix`, `refactor`, `chore`, `test`.
     - Body opsional (Bahasa Indonesia): daftar singkat dokumen yang disinkronkan.
   - Tunggu persetujuan eksplisit pengguna sebelum menjalankan perintah tulis Git.

2. **Commit & push setelah disetujui:**
   - Stage hanya path yang disetujui (`git add -- <path>`). Jangan pernah men-stage `.env`, `/docs/skripsi/`, `/.agents/`, `/vendor/`, `/node_modules/`, `/storage/`, atau perubahan di luar cakupan.
   - Jalankan `git commit` dengan pesan yang disetujui (gunakan beberapa flag `-m` untuk multi-baris).
   - Jalankan `git push origin main` (untuk perubahan dokumentasi) lalu laporkan hash commit singkat (`git rev-parse --short HEAD`) dan ringkasan hasil push.
