# Project brief: JADSTAR

20 Desember 2026

## Ringkasan proyek

JADSTAR adalah sistem web yang menyusun jadwal mata kuliah Universitas Klabat secara otomatis dengan Genetic Algorithm (GA), menggantikan penyusunan manual di Microsoft Excel yang selama ini memakan waktu sekitar 1–2 minggu pada tahap penjadwalan (dari total alur ±1 bulan).

| Item | Keterangan |
| --- | --- |
| Judul | JADSTAR: Sistem Penjadwalan Mata Kuliah Otomatis Menggunakan Genetic Algorithm di Universitas Klabat |
| Jenis | Proposal skripsi, mata kuliah Research Project 1, Program Studi Informatika, Fakultas Ilmu Komputer |
| Tim | Prayshe Sabathini Ibrahim (NIM 105022210121) dan Jovanka Tangkilisan (NIM 105022210102) |
| Dosen pembimbing | `[TBD]` |
| Narasumber | Prof. Ronny Hansje Walean (Wakil Rektor I) dan Rooswita M. A. Loing (Sekretaris Kantor Wakil Rektor) |
| Metode pengembangan | Prototype: Communication, Quick Planning, Modeling Quick Design, Construction of Prototype, Deployment Delivery and Feedback |
| Teknologi | PHP dengan arsitektur MVC (termasuk PHP CLI worker), MySQL, Apache, Tailwind CSS v4 (CLI), Vanilla JavaScript (Fetch API); deploy di VPS dengan HTTPS |
| Jadwal & tenggat | `[TBD]` |
| Status | Tahap rancangan (revisi 20 Desember 2026). Belum ada implementasi; contoh Teaching Load FILKOM ([FILKOM_Teaching_Load.xlsx](./FILKOM_Teaching_Load.xlsx)) sudah dianalisis, data ruangan & seluruh fakultas terbaru belum diterima |

> [!NOTE]
> Istilah kanonis proyek mengacu pada [GLOSSARY.md](./GLOSSARY.md). Keputusan arsitektur dan ruang lingkup kunci dicatat di [docs/adr/](./adr/).

## Latar belakang dan masalah

Kedua narasumber menyebut penyusunan jadwal manual dan input satu per satu ke Sistem Informasi Unklab (SIU) sebagai proses yang paling menyita waktu.

Alur yang berjalan sekarang:

1. Kaprodi dan Dekan menyusun teaching load (1–2 minggu).
2. Warek 1 memeriksa teaching load, lalu Komite Akademik memutuskannya.
3. Fakultas mengusulkan teaching load yang disetujui di SIU.
4. Sekretaris Warek 1 mengalokasikan ruangan, hari, dan jam secara manual di Excel, lalu memasukkannya ke menu scheduling SIU (1–2 minggu).

Total waktu seluruh alur sekitar satu bulan. Kendala yang disebut narasumber:

- Kapasitas ruangan tidak cukup karena pendaftar melebihi estimasi pre-registration, sehingga jadwal dipindah di awal semester.
- Jadwal menumpuk pada jam 08.30–12.00 karena fakultas atau dosen menghindari jam 07.00.
- Kelas paralel dibuka atau digabung mendadak.
- Mata kuliah tandem dipakai bersama dua hingga empat program studi.
- Jadwal berubah setelah terbit: tukar ruangan, mata kuliah susulan, dan pergeseran jadwal agar mahasiswa tidak bentrok.

**Catatan penting aturan akademik Unklab:** kontrak mata kuliah mahasiswa tidak dibatasi paket semester maupun program studi; selama prasyarat terpenuhi dan mata kuliah ada dalam kurikulum prodi, mahasiswa dapat mengontraknya. Karena itu, bentrok mahasiswa individual baru diketahui pada tahap KRS (di luar cakupan).

**Catatan klaim manfaat:** karena integrasi langsung ke SIU berada di luar cakupan, JADSTAR **tidak** mengklaim menghapus seluruh waktu input manual ke SIU. Efisiensi waktu difokuskan pada penyusunan **Teaching Load** interaktif di web, otomatisasi penyusunan jadwal dengan GA, serta **ekspor Excel berformat SIU** (mengisi kolom `Room`, `Day`, `Start`, `End` sesuai struktur Teaching Load) ([ADR-0001](./adr/0001-excel-bridge-instead-of-siu-integration.md)).

## Tujuan dan ruang lingkup

Proyek memiliki dua tujuan:

1. Merancang dan membangun sistem penjadwalan mata kuliah otomatis JADSTAR berbasis web di Universitas Klabat.
2. Menerapkan Genetic Algorithm di dalam JADSTAR untuk menghasilkan jadwal mata kuliah yang valid (`H(s) = 0`) serta mengevaluasi performa algoritmanya pada tiga skala data.

### Dalam cakupan

1. Login berbasis peran untuk **Admin**, **Pengelola Fakultas**, dan **Operator Akademik**.
2. Pengelolaan data master oleh **Operator Akademik** (fakultas, program studi, semester `0–9+`, kurikulum, dosen termasuk `Ket. Dosen`, `max_load` per kategori, dosen *placeholder* sementara, **Preferensi Dosen** opsional, mata kuliah, ruangan & jenis ruangan, **Slot Waktu** resmi Unklab).
3. Penyusunan **Teaching Load secara interaktif langsung di web** oleh **Pengelola Fakultas** (pilih kurikulum → pilih mata kuliah → atur paralel, **Grup Tandem** (`tandem_group_id`), `Pola Sesi`, `estimasi_peserta`, `kebutuhan_jenis_ruangan`, flag `perlu_dijadwalkan`, dan tetapkan dosen dengan hitung `Ttl. Load` otomatis real-time).
4. Pengaturan hard constraint (H1–H11) dan soft constraint (S1–S5) dengan bobot yang dapat dikonfigurasi.
5. **Validasi Pra-Jadwal (*Pre-flight Check*)** sebelum GA dijalankan.
6. Pembuatan jadwal otomatis dengan GA melalui proses latar belakang (**PHP CLI worker + tabel `ga_jobs` + polling progres**) ([ADR-0002](./adr/0002-async-cli-worker-for-ga-execution.md)).
7. Evaluasi dan validasi jadwal dengan status **`Feasible`**, **`Feasible with Warnings`**, atau **`Not Feasible`** (disimpan sebagai Draft, tidak boleh dipublikasikan) ([ADR-0003](./adr/0003-preflight-check-and-draft-not-feasible.md)).
8. **Edit manual tervalidasi real-time** dan **Penguncian Kelas (Lock)** untuk menangani perubahan jadwal pasca-terbit atau saat GA dijalankan ulang.
9. Publikasi jadwal per fakultas, program studi, dosen, mata kuliah, ruangan, dan waktu, serta laporan **PDF** dan **Excel berformat SIU**.

### Di luar cakupan

- Penjadwalan kegiatan akademik lain, termasuk ujian UTS dan UAS.
- Perbandingan GA dengan metode optimasi lain maupun kewajiban perbandingan kuantitatif terhadap jadwal manual semester lalu *(opsional jika data tersedia)*.
- Proses Kartu Rencana Studi (KRS) dan deteksi bentrok mahasiswa individual.
- Integrasi API atau basis data langsung dengan SIU.
- **Impor Excel** data master maupun **Teaching Load** (dihapus agar sistem lebih sederhana; penyusunan dilakukan langsung secara interaktif di web — lihat [ADR-0001](./adr/0001-excel-bridge-instead-of-siu-integration.md)).
- Alur status persetujuan eksternal Wakil Rektor I dan Komite Akademik *(ditunda untuk iterasi berikutnya)*.
- Algoritma regenerasi parsial khusus (kebutuhan perubahan ditangani melalui **Lock** + jalankan ulang GA atau edit manual tervalidasi).

## Pengguna dan pemangku kepentingan

Sistem memiliki tiga peran pengguna, masing-masing dengan hak akses dan dashboard sendiri.

| Peran | Tanggung jawab di JADSTAR |
| --- | --- |
| **Admin** | Memelihara sistem dan mengelola akun pengguna |
| **Pengelola Fakultas** | Menyusun dan mengajukan **Teaching Load** fakultasnya **secara interaktif di web** (pilih kurikulum, mata kuliah, paralel, **Grup Tandem**, **Pola Sesi**, `estimasi_peserta`, `kebutuhan_jenis_ruangan`, flag `perlu_dijadwalkan`, dan tetapkan dosen dengan hitung `Ttl. Load` otomatis) |
| **Operator Akademik** | Mengelola data master (termasuk **Slot Waktu**, batas `max_load` per `Ket. Dosen`, dan **Preferensi Dosen**), memverifikasi kelengkapan **Teaching Load**, mengatur constraint & bobot, menjalankan **Validasi Pra-Jadwal** dan GA, melakukan edit manual & **Lock**, serta mengevaluasi, mempublikasikan, dan mengekspor jadwal |

Wakil Rektor I dan Komite Akademik tetap berperan dalam proses persetujuan **Teaching Load** di luar sistem tanpa akun login di JADSTAR.

## Solusi dan arsitektur

JADSTAR berupa aplikasi web berarsitektur Model-View-Controller (MVC) dengan worker GA berbasis PHP CLI.

| Komponen | Teknologi | Peran |
| --- | --- | --- |
| View | HTML5, Tailwind CSS v4 (build CLI statis), Vanilla JavaScript (ES2025, Fetch API) | Form login, dashboard per peran, penyusun **Teaching Load** interaktif, polling progres GA, edit manual jadwal |
| Controller | PHP | Menerima request, otentikasi dan otorisasi, endpoint AJAX/JSON, orkestrasi validasi & job |
| Model | PHP | Logika bisnis, aturan constraint, operasi CRUD ke database |
| Database | MySQL | Data master, **Teaching Load** (`tandem_group_id`, `perlu_dijadwalkan`), **Preferensi Dosen**, akun pengguna, `ga_jobs`, jadwal hasil GA (termasuk flag `is_locked` & status Draft/Publik), constraint & konfigurasi bobot |
| Modul GA | PHP (CLI worker asinkron) | Mengambil job dari `ga_jobs`, menjalankan evolusi, menulis progres & hasil terbaik (*best-so-far*) |
| Modul ekspor | PhpSpreadsheet, Dompdf | Ekspor Excel berformat SIU (mengisi kolom `Room`, `Day`, `Start`, `End`) dan laporan PDF |
| Web server | Apache (XAMPP lokal, VPS produksi) | Menerima request, routing, HTTPS dengan domain dan SSL |

> [!IMPORTANT]
> **Bootstrap 5** dan **jQuery 3.0.0** dihapus sepenuhnya dari rancangan untuk menghindari konflik framework CSS serta celah XSS terdokumentasi pada jQuery < 3.5.0 (CVE-2020-11022 dan CVE-2020-11023).

### Aturan input Teaching Load interaktif di web (berbasis data FILKOM)

Berdasarkan analisis [FILKOM_Teaching_Load.xlsx](./FILKOM_Teaching_Load.xlsx) (225 baris, prodi `IF` 89, `SI` 89, `DKV` 47; 33 dosen termasuk lintas fakultas FEB & FATEK), form penyusunan **Teaching Load** di web mengikuti aturan berikut:

- **Prodi otomatis dari Kurikulum**: saat **Pengelola Fakultas** memilih kurikulum, kode prodi terisi otomatis (tidak ditebak dari awalan kode mata kuliah).
- **`Semester` fleksibel (`0–9+` atau kosong)**: menampung kelas dasar/matrikulasi (`0`, mis. `Mathematics`) dan mata kuliah pilihan/lanjut (`9`).
- **Dropdown baku `Ket. Dosen`**: pilihan terstandar **`Indeks`**, **`Tetap non-indeks`**, dan **`Staf`** (mencegah variasi penulisan seperti `Staf`/`Staff`), masing-masing memiliki batas **`max_load`** sendiri yang dikonfigurasi **Operator Akademik** (di data FILKOM: maks `Tetap non-indeks` 17, `Indeks` 16, `Staf` 6).
- **Dukungan dosen *placeholder***: mengizinkan entri dosen sementara (mis. `New Teacher 1`) yang mudah diganti ke dosen definitif tanpa menghapus kelas.
- **`Ttl. Load` otomatis real-time**: dihitung otomatis saat kelas ditambahkan ke dosen, beserta peringatan H11 jika melewati `max_load`.
- **Grup Tandem eksplisit (`tandem_group_id`)**: kelas gabungan lintas 2–4 prodi (termasuk beda kode/nama MK, mis. `Basic Computer Skill` + `Beginner Keyboarding`) dikelompokkan langsung lewat UI tanpa bergantung urutan baris.
- **Pemisahan kelas non-reguler (`perlu_dijadwalkan`)**: mata kuliah yang tidak memakai ruang kelas reguler (di data FILKOM: `Skripsi = Yes` seperti `Research Project I/II` dengan Load `1,5`, serta 12 baris MBKM/Magang/Independent Study dengan `SKS = 8` atau `4`) otomatis bertanda `perlu_dijadwalkan = Tidak` sehingga tetap dihitung pada beban dosen tetapi **tidak** masuk kromosom GA.
- **Pemetaan ruangan terbaru**: daftar ruangan & label `Charge Lab` (`No`, `General Comp.`, `Keyboarding`, `DKV Comp.`, `BYOD Computer Lab`) pada file contoh tidak selaras dengan nama ruangan di sheet `RUANGAN` lama — **pemetaan resmi menunggu daftar ruangan terbaru Unklab (`[TBD]`)**.

### Alur pembuatan jadwal

1. **Validasi Pra-Jadwal (*Pre-flight Check*) dijalankan otomatis oleh sistem** setiap kali **Operator Akademik** menekan *Generate Jadwal* (dan juga tersedia tombol cek manual opsional *Cek Kesiapan Data* setelah **Teaching Load** selesai disusun):
   - Memeriksa kelengkapan atribut wajib (dosen, `estimasi_peserta`, `kebutuhan_jenis_ruangan`, **Pola Sesi**) untuk seluruh kelas dengan `perlu_dijadwalkan = Ya`.
   - Memeriksa kelayakan kasar kapasitas (jumlah jam kelas per jenis ruangan vs total kapasitas slot ruangan jenis tersebut; `estimasi_peserta` terbesar vs ruangan terbesar yang sesuai jenisnya).
   - Memeriksa batas total load dosen (H11, mengacu `max_load` per `Ket. Dosen`) dan total jam mengajar dosen vs slot waktu tersedia.
   - Jika ditemukan *blocker* kritis, GA otomatis ditahan hingga data diperbaiki (atau di-*override* khusus H11 oleh **Operator Akademik**).
2. Jika lolos validasi, Controller membuat baris baru pada `ga_jobs` dan memicu worker PHP CLI di latar belakang (kelas berstatus **Lock** dipertahankan tetap).
3. Browser melakukan polling progres (`status`, `current_generation`, `best_fitness`, `hard_violations`) melalui Fetch API.
4. Worker menjalankan evolusi GA lalu memvalidasi solusi terbaik terhadap hard constraint dan soft constraint, menetapkan status:
   - **`Feasible`**: `H(s) = 0` dan `S(s) ≤ ambang_warning` (default `0,30`, dapat dikonfigurasi).
   - **`Feasible with Warnings`**: `H(s) = 0` dan `S(s) > ambang_warning` (layak dipublikasikan setelah ditinjau).
   - **`Not Feasible`**: `H(s) > 0` (**disimpan sebagai Draft** beserta daftar konflik per hard constraint; **tidak dapat dipublikasikan** sebelum `H(s) = 0`).
5. **Operator Akademik** dapat langsung mempublikasikan jadwal layak, melakukan **edit manual tervalidasi real-time**, atau memberi **Lock** pada kelas yang sudah rapi lalu menjalankan ulang GA untuk kelas sisanya.

## Rancangan Genetic Algorithm

Satu kromosom adalah satu jadwal lengkap (seluruh fakultas dalam satu run agar bentrok dosen lintas fakultas terdeteksi), dan satu kelas reguler (`perlu_dijadwalkan = Ya`) atau satu **Grup Tandem** (`tandem_group_id`) dalam **Teaching Load** adalah satu gen. Gen berisi referensi kelas (tetap), ruangan, dan **Slot Waktu** (variabel keputusan). Gen berstatus **Lock** dibekukan selama inisialisasi, crossover, mutasi, dan repair. Untuk kelas dengan lebih dari 1 pertemuan per minggu, seluruh sesinya diwariskan sebagai satu kesatuan gen.

### Pola Sesi dan Slot Waktu Universitas Klabat

Berdasarkan buku panduan akademik Universitas Klabat, pilihan **Pola Sesi** disimpan sebagai atribut per kelas di **Teaching Load**:

| SKS | Pertemuan/minggu | Durasi/pertemuan |
| --- | --- | --- |
| 1 | 1 | 1 jam |
| 2 | 1 | 2 jam |
| 2 | 2 | 1 jam |
| 3 | 1 | 2 jam *(terkonfirmasi sesuai buku panduan akademik)* |
| 3 | 2 | 1,5 jam |
| 4 | 2 | 2 jam |
| 5 | 2 | 2,5 jam |
| 6 | 3 | 2 jam |

Setiap **Slot Waktu** resmi menyertakan jeda persiapan/absensi 10 menit di awal jam kelas (contoh yang disebut tim: `07.10–08.30` untuk kelas 1 jam `[perlu verifikasi durasi 80 vs 50 menit saat input tabel master]`, dan `08.10–10.00` untuk kelas 2 jam). Karena blok resmi bervariasi dan mencakup durasi 1,5 serta 2,5 jam, waktu direpresentasikan lewat tabel master **Slot Waktu** yang dapat dikonfigurasi.

### Fungsi penalti dan fitness

Kualitas jadwal dihitung dengan fungsi penalti `f(s)` (seragam di seluruh dokumen; menggantikan notasi `P(s)` pada draf lama), lalu diubah menjadi fitness:

```latex
f(s) = W_H \cdot H(s) + S(s)
\text{Fitness}(s) = \frac{1}{1 + f(s)}
```

- `H(s)`: jumlah pelanggaran hard constraint.
- `W_H`: bobot tunggal seragam bernilai awal `10` (selaras antara teori dan implementasi).
- `S(s)`: jumlah terbobot pelanggaran soft constraint yang dinormalisasi ke rentang `0–1`.
- Jadwal valid bila `H(s) = 0`.

### Hard constraint (H1–H11)

| Kode | Constraint | Keterangan |
| --- | --- | --- |
| H1 | Kesesuaian kurikulum | Mata kuliah terdaftar pada kurikulum prodi yang menawarkannya |
| H2 | Kesesuaian periode semester aktif | Mata kuliah hanya dijadwalkan pada periode semester aktif (Ganjil/Genap/Summer) yang membukanya — bukan pembatasan kontrak lintas semester |
| H3 | Mata kuliah tandem | Kelas gabungan lintas 2–4 prodi menempati ruang dan **Slot Waktu** yang sama |
| H4 | Tidak ada bentrok dosen | Satu dosen tidak mengajar dua kelas pada waktu bersamaan, **termasuk lintas fakultas** |
| H5 | Tidak ada bentrok ruangan | Satu ruangan tidak dipakai dua kelas berbeda pada waktu bersamaan |
| H6 | Kapasitas ruangan | Kapasitas ruangan ≥ `estimasi_peserta` (dari pre-registration akhir semester lalu, atau input manual untuk kelas baru/susulan) |
| H7 | Ketersediaan ruangan | Ruangan tersedia/tidak sedang diblokir pada **Slot Waktu** terpilih |
| H8 | Kesesuaian jenis ruangan | Jenis ruangan sesuai `kebutuhan_jenis_ruangan` yang diisi di **Teaching Load** |
| H9 | Durasi perkuliahan | Durasi alokasi sesuai **Pola Sesi** kelas |
| H10 | Validitas slot waktu | Seluruh sesi berada pada **Slot Waktu** resmi yang aktif di data master |
| H11 | Batas total load dosen | Total load dosen tidak melebihi batas maksimum sesuai kategori `Ket. Dosen` (`Indeks`, `Tetap non-indeks`, `Staf`); **dicek saat input Teaching Load & Validasi Pra-Jadwal** (bukan lewat mutasi GA), tetap tercatat sebagai pelanggaran jika di-*override* **Operator Akademik** |

*Catatan:* bentrok mahasiswa individual tidak dimasukkan ke hard maupun soft constraint karena sistem kontrak Unklab berbasis prasyarat dan kurikulum prodi tanpa KRS di dalam JADSTAR.

### Soft constraint (S1–S5)

Bobot berikut adalah **nilai awal berbasis prioritas hasil wawancara** dan dapat dikonfigurasi oleh **Operator Akademik**. Data **Preferensi Dosen** bersifat opsional (kosong = penalti 0).

| Kode | Soft constraint | Bobot awal |
| --- | --- | --- |
| S1 | Preferensi waktu dosen | 0,20 |
| S2 | Preferensi ruangan dosen | 0,25 |
| S3 | Kepadatan jadwal dosen | 0,20 |
| S4 | Distribusi jadwal dosen | 0,15 |
| S5 | Distribusi mata kuliah | 0,20 |

### Operator dan parameter GA (nilai awal)

Seluruh parameter berikut merupakan rancangan eksperimen awal yang dapat dikonfigurasi dan akan dikalibrasi setelah data riil D1–D3 diterima.

| Tahap | Rancangan awal |
| --- | --- |
| Populasi awal | Alokasi ruangan dan **Slot Waktu** acak berdasarkan data master (mempertahankan gen **Lock**); ukuran uji 15, 30, atau 60 |
| Seleksi | Tournament Selection, ukuran turnamen 2 |
| Crossover | Uniform Crossover, peluang 0,8 |
| Mutasi | 0,05 per gen (tidak mengenai gen **Lock**); mengubah waktu, ruangan, atau keduanya |
| Elitism | Kromosom terbaik disalin langsung; sistem menyimpan *best-so-far* sepanjang generasi |
| Repair | Maksimum 10 iterasi per kromosom; gen yang gagal diperbaiki membuat kromosom tidak valid |
| Terminasi | Fitness 1, stagnasi 10 generasi berturut-turut, atau batas generasi (awal: 100, dapat dinaikkan setelah uji skala D3) |

## Metodologi

Pengembangan memakai model prototype sehingga hasil implementasi diperlihatkan kepada pengguna dan disesuaikan dengan umpan balik mereka. Penelitian berjalan dalam delapan tahap:

1. Identifikasi masalah
2. Studi literatur
3. Pengumpulan data
4. Analisis kebutuhan
5. Perancangan sistem
6. Implementasi sistem
7. Pengujian sistem
8. Penyusunan laporan

**Pendekatan data penelitian: metode campuran (mixed-methods)**:
- **Data kualitatif**: wawancara terstruktur (11 pertanyaan; 2 wawancara sudah tercatat dengan Warek I dan Sekretaris Warek I) serta catatan umpan balik pengguna pada iterasi prototype/UAT.
- **Data kuantitatif**: hasil 90 run pengujian performa GA dan skor kuesioner Likert pada UAT.

Data sekunder adalah [FILKOM_Teaching_Load.xlsx](./FILKOM_Teaching_Load.xlsx) (skala D2 satu fakultas: 225 baris, 33 dosen, prodi IF/SI/DKV) sebagai referensi struktur data dan pengujian awal; daftar ruangan terbaru Unklab dan data seluruh fakultas (D3) masih menunggu.

## Rencana pengujian

| Jenis | Tujuan | Cakupan | Instrumen / Ambang lulus |
| --- | --- | --- | --- |
| **Black Box Testing** | Memastikan seluruh fungsi berjalan sesuai spesifikasi | Login per peran, data master & **Slot Waktu**, `max_load` per `Ket. Dosen`, **Preferensi Dosen**, penyusun **Teaching Load** interaktif (termasuk **Grup Tandem** & `perlu_dijadwalkan`), constraint & bobot, **Validasi Pra-Jadwal**, GA async + polling progres, edit manual & **Lock**, status `Feasible` / `Feasible with Warnings` / `Not Feasible`, publikasi, ekspor PDF & Excel berformat SIU | Tabel skenario *input → output diharapkan → Lulus/Gagal*; ambang lulus: **100% skenario fungsi utama lulus** tanpa error fatal |
| **User Acceptance Testing (UAT)** | Mengukur penerimaan pengguna terhadap alur dan tampilan sistem | 1 **Admin**, 1 **Operator Akademik** (Sekretaris Warek I), dan minimal 2–3 **Pengelola Fakultas** (perwakilan Kaprodi/Dekan) | Kuesioner skala Likert 1–5 (fungsionalitas, kemudahan pakai, kesesuaian alur, kejelasan laporan) + catatan feedback kualitatif; ambang lulus: **rata-rata ≥ 3,5 (≥ 70%)** |
| **GA Performance Testing** | Menilai ketercapaian jadwal valid (`H(s) = 0`), konvergensi, dan waktu komputasi GA | 3 skala data (D1 satu prodi, D2 satu fakultas, D3 seluruh fakultas) × 3 ukuran populasi (15, 30, 60) × 10 pengulangan (*seed* 1–10) = **90 run** | Statistik deskriptif (rata-rata, min, maks, simpangan baku) tanpa kewajiban baseline manual |

Metrik **GA Performance Testing**:
- Validitas jadwal: nilai fitness, pelanggaran hard constraint, penalti soft constraint, dan tingkat keberhasilan (% run dengan `H(s) = 0`).
- Fitness progression: fitness terbaik dan rata-rata populasi per generasi.
- Convergence behavior: generasi saat jadwal valid pertama muncul, generasi saat fitness berhenti membaik, dan alasan berhenti.
- Pengaruh ukuran populasi dan ukuran data terhadap kualitas solusi, keberhasilan, dan waktu komputasi (antarskala memakai rasio pelanggaran terhadap jumlah gen).
- Runtime dari inisialisasi hingga jadwal terbaik.

## Lingkungan pengembangan

| Kategori | Perangkat | Versi |
| --- | --- | --- |
| Desain | Figma | 126.11.7 |
| Backend | PHP | 8.5.11 |
| Frontend | HTML, CSS, JavaScript | HTML5, CSS3, ES2025 (Vanilla JS + Fetch API) |
| Framework CSS | Tailwind CSS (Tailwind CLI) | v4 (`[TBD]` versi minor & Node.js) |
| Library backend | PhpSpreadsheet, Dompdf | `[TBD]` |
| Database | MySQL | `[TBD]` |
| Web server | Apache HTTP Server | 2.4.70 |
| Server lokal | XAMPP | 8.5.12 |
| Server produksi | VPS | `[TBD]` (wajib mendukung PHP CLI worker) |

Perangkat keras pengembangan: Acer Aspire A315-23, AMD Ryzen 3 3250U (2,60 GHz), RAM 8 GB, AMD Radeon Vega 3.

## Risiko tersisa dan checklist perbaikan proposal asli

### Risiko & item terbuka yang perlu dipantau

1. **Daftar ruangan & pemetaan jenis ruangan resmi terbaru belum diterima (`[TBD]`).** Sheet `RUANGAN` pada file contoh `FILKOM_Teaching_Load.xlsx` tidak lagi selaras dengan nama/jenis ruangan Unklab saat ini (dan ada ruangan tanpa kapasitas serta label `DKV Comp.`/`BYOD` yang tidak cocok). Data ruangan baru wajib diperoleh sebelum pengujian nyata.
2. **Data lengkap seluruh fakultas (D3) belum diterima.** Kalibrasi ukuran populasi, batas generasi, dan durasi runtime riil di VPS/laptop baru bisa dipastikan setelah data D3 masuk.
3. **Verifikasi jam detail Slot Waktu Unklab.** Perlu memastikan apakah contoh `07.10–08.30` untuk kelas 1 jam benar berdurasi 80 menit atau `07.10–08.00` (50 menit + 10 menit jeda awal).
4. **Metadata proyek & batas resmi `max_load` belum lengkap.** Nama dosen pembimbing, jadwal pengerjaan, tenggat, dan batas resmi `max_load` per `Ket. Dosen` masih `[TBD]`.
5. **Risiko pertanyaan sidang terkait perbandingan manual.** Karena baseline jadwal manual tidak diwajibkan, pastikan rumusan masalah, tujuan, dan kesimpulan tidak menjanjikan klaim *"lebih optimal/efisien daripada proses manual"* secara kuantitatif.

### Checklist perbaikan untuk disalin ke dokumen proposal skripsi asli

- [ ] Selaraskan rumusan masalah, tujuan, dan batasan: masukkan **penyusun Teaching Load interaktif di web**, **ekspor Excel berformat SIU (tanpa impor Excel)**, **edit manual + Lock**, **Validasi Pra-Jadwal**, **GA asinkron (PHP CLI)**; hapus klaim penghapusan penuh waktu input SIU dan klaim perbandingan manual.
- [ ] Ganti istilah peran **Akademik** → **Operator Akademik** dan **Kaprodi dan Dekan** → **Pengelola Fakultas** di seluruh bab & diagram.
- [ ] Perbarui stack UI menjadi **Tailwind CSS v4 (CLI) + Vanilla JS (Fetch API)**; hapus seluruh penyebutan **Bootstrap 5** dan **jQuery 3.0.0**.
- [ ] Perbarui daftar hard constraint menjadi **H1–H11** (H1 kurikulum prodi, H2 periode semester aktif, H4 lintas fakultas, H11 batas total load per `Ket. Dosen` di pra-jadwal) dan seragamkan **`W_H = 10` tunggal** antara Bab 2 dan Bab 3.
- [ ] Tambahkan aturan **Grup Tandem** (`tandem_group_id`), flag **`perlu_dijadwalkan`** (pemisahan Skripsi & MBKM/Magang/Independent Study), serta dukungan `Semester 0–9+` dan dosen *placeholder*.
- [ ] Tambahkan tabel **Pola Sesi** Unklab (1–6 SKS) dan penjelasan jeda 10 menit pada **Slot Waktu**.
- [ ] Tambahkan definisi tegas status **`Feasible`**, **`Feasible with Warnings`**, dan **`Not Feasible`** (disimpan sebagai Draft, diblokir dari publikasi).
- [ ] Ubah pernyataan jenis data penelitian di Bab 3.5.1 menjadi **metode campuran** (kualitatif + kuantitatif).
- [ ] Lengkapi rancangan **Black Box Testing** dan **UAT** (skenario, jumlah responden, skala Likert, ambang lulus).
- [ ] Perbaiki **Tabel 3.12**: samakan ruangan Parent 2 (C3) untuk G1 dan G2 agar konsisten dengan Tabel 3.6 (R1 dan R3, bukan R3 dan R1).
- [ ] Ganti seluruh notasi **`P(s)`** pada contoh perhitungan Bab 3.3.3 menjadi **`f(s)`**.
- [ ] Catat dasar penetapan **bobot awal S1–S5** dan bahwa parameter GA dapat dikonfigurasi.
- [ ] Isi metadata `[TBD]`: dosen pembimbing, jadwal proyek, tenggat, versi Node.js/MySQL/PhpSpreadsheet/Dompdf, rincian VPS, daftar resmi ruangan terbaru, dan batas resmi `max_load` per `Ket. Dosen`.
