# Spesifikasi Sistem JADSTAR

**Sistem Penjadwalan Mata Kuliah Otomatis Menggunakan Genetic Algorithm di Universitas Klabat**

> Dokumen ini disusun berdasarkan [GLOSSARY.md](./GLOSSARY.md), [project_brief.md](./project_brief.md), [ARCHITECTURE.md](./ARCHITECTURE.md), [PHP_STANDART.md](./standarts/PHP_STANDART.md), serta ADR-0001 s.d. ADR-0005. Status: **Menunggu Peninjauan Manusia (Human Review)**.

---

## Problem Statement (Pernyataan Masalah)

Penyusunan jadwal mata kuliah di Universitas Klabat masih dilakukan secara manual menggunakan Microsoft Excel. Seluruh alur memakan waktu sekitar satu bulan: penyusunan **Teaching Load** oleh Kaprodi dan Dekan berlangsung 1–2 minggu, diikuti oleh pemeriksaan Wakil Rektor I dan keputusan Komite Akademik, pengusulan di SIU, serta alokasi ruangan, hari, dan jam secara manual di Excel lalu input satu per satu ke menu scheduling SIU oleh Sekretaris Wakil Rektor I (1–2 minggu).

Dalam proses manual tersebut, pengguna menghadapi sejumlah kendala berulang:

- Kapasitas ruangan tidak mencukupi karena jumlah pendaftar aktual melebihi estimasi pre-registration, sehingga jadwal harus dipindah pada awal semester.
- Jadwal menumpuk pada rentang jam 08.30–12.00 karena fakultas atau dosen menghindari jam 07.00.
- Kelas paralel dibuka atau digabung secara mendadak.
- Mata kuliah tandem dipakai bersama lintas 2–4 program studi (bahkan dengan kode atau nama mata kuliah yang berbeda).
- Jadwal berubah setelah terbit akibat tukar ruangan, mata kuliah susulan, atau pergeseran jadwal.
- Penyusunan **Teaching Load** berbasis spreadsheet rawan data tidak seragam (misalnya variasi penulisan kategori dosen, nama ruangan yang tidak selaras, serta penandaan kelas tandem yang hanya bergantung pada urutan baris) dan tidak memiliki validasi beban mengajar dosen maupun kelayakan ruang secara otomatis.

## Solution (Solusi)

JADSTAR adalah aplikasi web **Modular Monolith** berbasis **custom PHP MVC** tanpa framework eksternal (ADR-0004) yang menggantikan penyusunan jadwal manual di Excel dengan dua alur utama:

1. **Penyusunan Teaching Load interaktif di web** oleh **Pengelola Fakultas** berbasis data master kurikulum, dosen, ruangan, dan **Slot Waktu** resmi Universitas Klabat, dilengkapi perhitungan **Total Load** real-time, pembentukan **Grup Tandem** eksplisit, pemisahan **Kelas Non-Reguler** melalui flag `perlu_dijadwalkan`, dan dukungan **Dosen Placeholder**.
2. **Penjadwalan otomatis berbasis Genetic Algorithm (GA)** yang dijalankan oleh **Operator Akademik** secara asinkron di latar belakang dengan pemantauan progres langsung di browser, diawali **Validasi Pra-Jadwal**, serta didukung **edit manual tervalidasi real-time**, **Penguncian Kelas (Lock)**, dan klasifikasi status jadwal (`Feasible`, `Feasible with Warnings`, `Not Feasible`).

Sebagai jembatan semi-otomatis ke Sistem Informasi Unklab (SIU) tanpa integrasi API/basis data langsung dan tanpa impor Excel, JADSTAR menyediakan **ekspor Excel berformat SIU** (mengisi kolom `Room`, `Day`, `Start`, `End` sesuai struktur **Teaching Load**) serta laporan **PDF** untuk jadwal yang sudah valid (`H(s) = 0`). Klaim efisiensi waktu difokuskan pada penyusunan **Teaching Load** interaktif, otomatisasi penjadwalan dengan GA, dan pembuatan file ekspor siap pakai.

---

## User Stories (Cerita Pengguna)

### Autentikasi & Manajemen Pengguna

1. Sebagai seorang **Admin**, **Operator Akademik**, atau **Pengelola Fakultas**, saya ingin masuk ke sistem menggunakan kredensial yang valid, sehingga saya dapat mengakses dashboard dan fitur sesuai peran saya.
2. Sebagai seorang **Admin**, saya ingin membuat, melihat, mengubah, dan menonaktifkan akun pengguna untuk seluruh peran, sehingga hanya pihak berwenang yang dapat menggunakan sistem.
3. Sebagai seorang pengguna sistem, saya ingin keluar dari sesi dengan aman dan ditolak saat mencoba mengakses halaman peran lain, sehingga data penjadwalan tetap terlindungi.

### Pengelolaan Data Master

4. Sebagai seorang **Operator Akademik**, saya ingin mengelola data fakultas, program studi, semester (termasuk `0–9+` atau kosong), kurikulum, dan mata kuliah, sehingga seluruh struktur akademik Universitas Klabat terwakili secara akurat.
5. Sebagai seorang **Operator Akademik**, saya ingin mengelola data dosen beserta kategori `Ket. Dosen` baku (`Indeks`, `Tetap non-indeks`, `Staf`), batas beban mengajar default per kategori, serta *override* batas beban mengajar opsional per individu dosen beserta catatannya, sehingga aturan beban mengajar sesuai kebijakan kampus.
6. Sebagai seorang **Operator Akademik**, saya ingin menambahkan dan mengelola **Preferensi Dosen** (waktu dan ruangan yang diharapkan) secara opsional, sehingga sistem dapat memperhitungkannya sebagai soft constraint tanpa menimbulkan penalti jika dikosongkan.
7. Sebagai seorang **Operator Akademik**, saya ingin mengelola data ruangan, jenis ruangan, kapasitas, dan blokir ketersediaan ruangan pada **Slot Waktu** tertentu, sehingga algoritma tidak menempatkan kelas pada ruangan yang tidak sesuai atau tidak tersedia.
8. Sebagai seorang **Operator Akademik**, saya ingin mengelola tabel master **Slot Waktu** resmi Universitas Klabat (termasuk jeda persiapan dan absensi 10 menit di awal jam kelas), sehingga alokasi waktu mengikuti jadwal resmi kampus untuk seluruh durasi **Pola Sesi** (1; 1,5; 2; dan 2,5 jam).

### Penyusunan & Verifikasi Teaching Load

9. Sebagai seorang **Pengelola Fakultas**, saya ingin menyusun **Teaching Load** fakultas saya secara interaktif langsung di web dengan memilih kurikulum sehingga program studi terisi otomatis, sehingga tidak terjadi kesalahan penulisan kode prodi.
10. Sebagai seorang **Pengelola Fakultas**, saya ingin menentukan kelas paralel, `estimasi_peserta`, `kebutuhan_jenis_ruangan`, dan **Pola Sesi** (1–6 SKS sesuai buku panduan akademik) pada setiap baris **Teaching Load**, sehingga setiap kelas memiliki data lengkap untuk dijadwalkan.
11. Sebagai seorang **Pengelola Fakultas**, saya ingin menandai kelas non-reguler (seperti Skripsi, MBKM, Magang, dan Independent Study) dengan flag `perlu_dijadwalkan = Tidak`, sehingga beban mengajar dosennya tetap dihitung tetapi kelas tersebut tidak dimasukkan ke dalam kromosom GA.
12. Sebagai seorang **Pengelola Fakultas**, saya ingin membentuk **Grup Tandem** secara eksplisit lintas 2–4 program studi (termasuk mata kuliah dengan kode atau nama berbeda), sehingga kelas gabungan selalu dijadwalkan pada ruangan dan **Slot Waktu** yang sama.
13. Sebagai seorang **Pengelola Fakultas**, saya ingin menambahkan dosen *placeholder* sementara pada sebuah kelas dan menggantinya dengan dosen definitif tanpa menghapus data kelas, sehingga penyusunan **Teaching Load** tidak terhambat ketika nama dosen belum final.
14. Sebagai seorang **Pengelola Fakultas**, saya ingin melihat perhitungan **Total Load** dosen secara real-time beserta peringatan jika beban mengajar melebihi `max_load` kategorinya (H11), sehingga ketidaksesuaian beban terdeteksi sejak awal.
15. Sebagai seorang **Pengelola Fakultas**, saya ingin mengajukan **Teaching Load** fakultas yang telah selesai disusun (`Draft` → `Diajukan`), sehingga **Operator Akademik** dapat memverifikasinya.
16. Sebagai seorang **Operator Akademik**, saya ingin memeriksa kelengkapan **Teaching Load** yang diajukan dan mengubah statusnya menjadi `Terverifikasi`, sehingga hanya data yang siap yang masuk ke tahap penjadwalan.

### Konfigurasi Constraint & Validasi Pra-Jadwal

17. Sebagai seorang **Operator Akademik**, saya ingin mengatur bobot soft constraint (S1–S5), **Ambang Peringatan** (`ambang_warning`, default `0,30`), bobot penalti hard constraint (`W_H`, default `10`), serta parameter GA (ukuran populasi, crossover, mutasi, batas generasi, seed), sehingga saya dapat menyesuaikan perilaku penjadwalan dengan kebutuhan semester.
18. Sebagai seorang **Operator Akademik**, saya ingin menjalankan **Validasi Pra-Jadwal** secara manual (maupun otomatis saat menekan tombol buat jadwal) untuk memeriksa kelengkapan atribut wajib, kecukupan kasar kapasitas ruangan, batas beban mengajar dosen (H11), dan total jam mengajar dosen terhadap **Slot Waktu** tersedia, sehingga ketidaklayakan data terdeteksi sebelum GA dijalankan.
19. Sebagai seorang **Operator Akademik**, saya ingin sistem menahan eksekusi GA jika ditemukan *blocker* kritis pada **Validasi Pra-Jadwal**, namun tetap mengizinkan *override* khusus untuk pelanggaran H11 dengan pencatatan log, sehingga keputusan akademik tetap terkendali.

### Eksekusi Genetic Algorithm Asinkron & Evaluasi Status

20. Sebagai seorang **Operator Akademik**, saya ingin menjalankan pembuatan jadwal otomatis berbasis GA untuk seluruh fakultas dalam satu proses latar belakang tanpa terputus batas waktu HTTP, sehingga bentrok dosen lintas fakultas dapat terdeteksi dan dicegah.
21. Sebagai seorang **Operator Akademik**, saya ingin memantau progres eksekusi GA secara langsung (status job, generasi saat ini, fitness terbaik, dan jumlah pelanggaran hard constraint), sehingga saya mengetahui perkembangan komputasi tanpa harus menyegarkan halaman.
22. Sebagai seorang **Operator Akademik**, saya ingin sistem mengklasifikasikan hasil terbaik (*best-so-far*) ke dalam status **`Feasible`** (`H(s) = 0` dan `S(s) ≤ ambang_warning`), **`Feasible with Warnings`** (`H(s) = 0` dan `S(s) > ambang_warning`), atau **`Not Feasible`** (`H(s) > 0`), sehingga kelayakan publikasi jelas dan terukur.
23. Sebagai seorang **Operator Akademik**, saya ingin hasil berstatus **`Not Feasible`** tetap disimpan sebagai Draft beserta daftar konflik per hard constraint, sehingga saya dapat memperbaikinya tanpa membuang hasil komputasi.

### Penyesuaian Manual, Penguncian Kelas (Lock), Publikasi & Ekspor

24. Sebagai seorang **Operator Akademik**, saya ingin mengedit alokasi ruangan atau **Slot Waktu** suatu kelas secara manual dengan pemeriksaan konflik real-time, sehingga saya dapat menyelesaikan sisa konflik atau perubahan pasca-terbit dengan cepat.
25. Sebagai seorang **Operator Akademik**, saya ingin memberi tanda **Penguncian Kelas (Lock)** pada kelas yang alokasinya sudah tepat dan menjalankan ulang GA hanya untuk kelas yang tidak dikunci, sehingga jadwal yang sudah stabil tidak berubah.
26. Sebagai seorang **Operator Akademik**, saya ingin mempublikasikan jadwal hanya jika statusnya `Feasible` atau `Feasible with Warnings` (`H(s) = 0`), sehingga jadwal yang mengandung bentrok dosen atau ruangan tidak pernah terpublikasi.
27. Sebagai seorang **Operator Akademik**, saya ingin melihat dan memfilter jadwal berdasarkan fakultas, program studi, dosen, mata kuliah, ruangan, dan **Slot Waktu**, sehingga peninjauan dan pencarian kelas menjadi mudah.
28. Sebagai seorang **Operator Akademik**, saya ingin mengekspor jadwal yang sudah valid (`H(s) = 0`) ke format **Excel berformat SIU** (mengisi kolom `Room`, `Day`, `Start`, `End` sesuai struktur **Teaching Load**) dan **PDF**, sehingga jadwal siap dimasukkan ke SIU dan dibagikan ke pemangku kepentingan.

---

## Implementation Decisions (Keputusan Implementasi)

### Arsitektur & Teknologi

- **Arsitektur Modular Monolith berbasis custom PHP MVC tanpa framework eksternal (ADR-0004)** mengikuti standar [PHP_STANDART.md](./standarts/PHP_STANDART.md): PSR-4 (`App\` => `app/`), pemisahan modul di `app/Modules/`, lapisan inti di `app/Core/`, mesin optimasi murni di `app/GA/`, *constructor dependency injection*, isolasi superglobal pada `Request`/`Session`, SQL hanya di `Repository` dengan PDO *prepared statements*, serta perlindungan CSRF token, escaping XSS, `password_hash`, *session hardening*, dan RBAC untuk 3 peran (**Admin**, **Pengelola Fakultas**, **Operator Akademik**).
- **Antarmuka pengguna (ADR-0005)** menggunakan HTML5, Tailwind CSS v4 (build CLI statis ke `public/assets/css/app.css`), dan Vanilla JavaScript (ES2025, Fetch API). Bootstrap 5 dan jQuery 3.0.0 tidak digunakan untuk menghindari konflik CSS dan kerentanan XSS (`CVE-2020-11022` dan `CVE-2020-11023`).
- **Database MySQL** menyimpan data master (fakultas, prodi, semester, kurikulum, mata kuliah, dosen beserta `Ket. Dosen`, `max_load_override`, `catatan_load`, placeholder, **Preferensi Dosen**, ruangan, jenis ruangan, blokir ketersediaan ruangan, **Slot Waktu**), **Teaching Load** (`tandem_group_id`, `perlu_dijadwalkan`, `estimasi_peserta`, `kebutuhan_jenis_ruangan`, **Pola Sesi**), konfigurasi constraint & parameter GA, `ga_jobs`, serta jadwal hasil GA (`is_locked` dan status Draft/Publik).
- **Tidak ada fitur impor Excel** (ADR-0001). Penyusunan **Teaching Load** dilakukan sepenuhnya melalui antarmuka web.

### Eksekusi GA Asinkron (ADR-0002)

- GA dijalankan melalui **PHP CLI worker** terpisah di latar belakang untuk menghindari batas waktu `max_execution_time` HTTP pada dataset skala seluruh fakultas (D3).
- Komunikasi antara web request dan worker dilakukan melalui tabel `ga_jobs` (menyimpan status, seed, parameter, generasi saat ini, fitness terbaik, jumlah pelanggaran hard constraint, pesan error, dan hasil).
- Browser memantau progres melalui endpoint polling AJAX (Fetch API).

### Validasi Pra-Jadwal & Penanganan Draft `Not Feasible` (ADR-0003)

- **Validasi Pra-Jadwal** dijalankan otomatis sebelum job GA dibuat (dan tersedia secara manual) untuk memeriksa: kelengkapan atribut wajib kelas dengan `perlu_dijadwalkan = Ya`, kecukupan kasar kapasitas ruangan per jenis, batas beban mengajar dosen (H11), serta total jam mengajar dosen terhadap slot tersedia.
- Hasil GA terbaik (*best-so-far*) selalu disimpan meskipun berstatus **`Not Feasible`** (`H(s) > 0`), disertai daftar konflik per hard constraint.
- Gate publikasi dan ekspor resmi (`Excel SIU` dan `PDF`) hanya diizinkan pada status `Feasible` atau `Feasible with Warnings` (`H(s) = 0`).

### Model Genetic Algorithm

- **Representasi kromosom:** Satu kromosom mewakili jadwal lengkap seluruh fakultas dalam satu run (agar bentrok dosen lintas fakultas terdeteksi). Satu kelas reguler (`perlu_dijadwalkan = Ya`) atau satu **Grup Tandem** (`tandem_group_id`) adalah satu gen yang berisi referensi kelas tetap, ruangan, dan **Slot Waktu**. Gen berstatus **Lock** dibekukan pada inisialisasi, crossover, mutasi, dan repair. Untuk kelas dengan lebih dari satu pertemuan per minggu, seluruh sesinya diwariskan sebagai satu kesatuan gen.
- **Pola Sesi & Slot Waktu:** Mendukung kombinasi 1–6 SKS (1×1 jam, 1×2 jam, 2×1 jam, 3 SKS 1×2 jam, 3 SKS 2×1,5 jam, 4 SKS 2×2 jam, 5 SKS 2×2,5 jam, 6 SKS 3×2 jam). Setiap **Slot Waktu** resmi mencakup 10 menit awal untuk persiapan dan pengambilan absensi (contoh terkonfirmasi: blok 1,5 jam pada 07.00–07.10 persiapan/absensi + 07.10–08.30 sesi belajar 80 menit).
- **Fungsi penalti & fitness:**
  - `f(s) = W_H * H(s) + S(s)` dengan `W_H = 10` (seragam).
  - `Fitness(s) = 1 / (1 + f(s))`.
  - `S(s)` adalah penalti soft constraint terbobot yang dinormalisasi ke rentang `0–1`.
- **Hard constraint (H1–H11):** Kesesuaian kurikulum (H1), kesesuaian periode semester aktif (H2), kesatuan mata kuliah tandem (H3), tidak ada bentrok dosen termasuk lintas fakultas (H4), tidak ada bentrok ruangan (H5), kapasitas ruangan ≥ `estimasi_peserta` (H6), ketersediaan ruangan (H7), kesesuaian jenis ruangan (H8), durasi sesuai **Pola Sesi** (H9), validitas **Slot Waktu** (H10), dan batas total load dosen sesuai `Ket. Dosen` (H11, dicek pada input **Teaching Load** & **Validasi Pra-Jadwal**, tetap tercatat jika di-*override*).
- **Soft constraint (S1–S5, bobot awal):** Preferensi waktu dosen (`0,20`), preferensi ruangan dosen (`0,25`), kepadatan jadwal dosen (`0,20`), distribusi jadwal dosen (`0,15`), dan distribusi mata kuliah (`0,20`). Preferensi dosen bersifat opsional (kosong = penalti 0). Rumus normalisasi awal `S1–S5 ∈ [0,1]` (dapat disesuaikan saat kalibrasi P1/uji data):
  - `S(s) = 0,20 * S1(s) + 0,25 * S2(s) + 0,20 * S3(s) + 0,15 * S4(s) + 0,20 * S5(s)`, dengan aturan jika penyebut `0` maka `Si(s) = 0`.
  - `S1(s)`: jumlah kelas yang tidak sesuai preferensi waktu dibagi total kelas dari dosen yang mengisi preferensi waktu.
  - `S2(s)`: jumlah kelas yang tidak sesuai preferensi ruangan dibagi total kelas dari dosen yang mengisi preferensi ruangan.
  - `S3(s)`: jumlah slot kosong di antara kelas pada hari yang sama (dijumlah per dosen) dibagi total pasangan jeda potensial pada hari yang sama.
  - `S4(s)`: jumlah `max(0, beban jam hari terpadat - rata-rata ideal)` per dosen dibagi total jam mengajar seluruh dosen.
  - `S5(s)`: jumlah slot waktu yang melebihi batas kelas rata-rata per slot dibagi total kelas reguler terjadwal.
- **Operator & parameter awal:** Populasi acak menghormati **Lock** (uji 15, 30, 60), Tournament Selection (`k = 2`), Uniform Crossover (`0,8`), Mutasi per gen (`0,05`, tidak mengenai **Lock**), Repair (maks 10 iterasi, tidak mengubah **Lock** & H11), Elitism + *best-so-far*, Terminasi (`Fitness = 1`, stagnasi 10 generasi, atau batas generasi awal 100).
- Evaluator constraint menggunakan indeks in-memory tanpa query database di dalam loop evolusi.

### Kriteria Penerimaan Terukur Tambahan

- **FR-002 (Manajemen akun):** **Admin** dapat membuat akun baru dengan role valid dan password ter-hash, melihat daftar akun, mengubah data/role, serta menonaktifkan akun; akun nonaktif ditolak saat login.
- **FR-004 (Data master akademik):** **Operator Akademik** dapat tambah/lihat/ubah/hapus data; input semester menerima `0–9+` atau kosong; kode unik divalidasi (tidak duplikat); data yang sedang dipakai **Teaching Load** tidak dapat dihapus sembarangan.
- **FR-007 (Data ruangan & blokir):** **Operator Akademik** dapat menyimpan ruangan dengan kapasitas numerik `> 0`, memilih jenis ruangan baku, serta memblokir ruangan pada **Slot Waktu** tertentu; blokir tersimpan dan terbaca oleh evaluator H7.
- **FR-009 (Teaching Load dari kurikulum):** Saat **Pengelola Fakultas** memilih kurikulum pada form **Teaching Load**, kolom program studi terisi otomatis sesuai relasi kurikulum dan hanya menampilkan mata kuliah yang sesuai.
- **FR-010 (Atribut baris Teaching Load):** Baris **Teaching Load** hanya tersimpan bila `estimasi_peserta` numerik (`≥ 0`), `kebutuhan_jenis_ruangan` valid, dan **Pola Sesi** sesuai tabel resmi (1–6 SKS).
- **FR-013 (Dosen Placeholder):** Kelas dapat disimpan dengan **Dosen Placeholder** sementara; saat diganti ke dosen definitif, seluruh atribut kelas (SKS, peserta, **Pola Sesi**, **Grup Tandem**) tetap utuh dan **Total Load** terhitung ulang otomatis.
- **FR-014 (Total Load real-time & H11):** Setiap tambah/ubah/hapus kelas pada dosen langsung memperbarui nilai **Total Load** di tampilan; jika melebihi **Batas Beban Mengajar** efektif, indikator peringatan H11 langsung tampil.
- **FR-015 (Pengajuan Teaching Load):** Tombol ajukan hanya berhasil jika minimal ada 1 baris kelas dan atribut wajib lengkap; setelah status berubah ke `Diajukan`, data terkunci dari pengubahan bebas oleh **Pengelola Fakultas** (kecuali dikembalikan).
- **FR-016 (Verifikasi Teaching Load):** **Operator Akademik** dapat melihat daftar **Teaching Load** berstatus `Diajukan`, memeriksa kelengkapan, lalu mengubah status ke `Terverifikasi`; hanya data `Terverifikasi` yang diproses oleh **Validasi Pra-Jadwal** dan GA.
- **FR-024 (Edit manual real-time):** Saat **Operator Akademik** memindahkan ruangan atau **Slot Waktu** kelas, sistem langsung menampilkan status konflik (H3–H10) sebelum perubahan disimpan, lalu memperbarui status jadwal (**Feasible** / **Feasible with Warnings** / **Not Feasible**).
- **FR-027 (Tampilan & filter jadwal):** Jadwal dapat difilter menurut fakultas, prodi, dosen, mata kuliah, ruangan, dan **Slot Waktu** (dapat dikombinasikan); hasil yang tampil hanya baris yang cocok dengan seluruh filter aktif.

### Target Performa & Keandalan

- **Performa numerik awal:** Waktu respons HTTP biasa (tanpa eksekusi GA) `≤ 3 detik`; durasi eksekusi GA awal untuk 100 generasi pada VPS 2 vCPU/2 GB RAM: D1 `≤ 10 detik`, D2 `≤ 60 detik`, D3 `≤ 5 menit` per run (dapat disesuaikan setelah benchmark 90-run).
- **Keandalan/ketersediaan:** Sistem tersedia selama periode penyusunan jadwal dan pengujian (*best-effort* di VPS tunggal tanpa target SLA formal 24/7); backup database MySQL dilakukan harian secara otomatis (`mysqldump`) atau sebelum rilis/perubahan besar; pemulihan worker PHP CLI menandai job yang terhenti atau *timeout* sebagai `failed` beserta pesan error di tabel `ga_jobs` tanpa mengganggu data **Teaching Load** maupun jadwal yang sudah dipublikasikan.

### Ekspor & Pelaporan

- Ekspor **Excel berformat SIU** (menggunakan PhpSpreadsheet) mengisi kolom `Room`, `Day`, `Start`, `End` sesuai struktur **Teaching Load**.
- Ekspor **PDF** (menggunakan Dompdf) menyajikan laporan jadwal terstruktur untuk jadwal yang valid (`H(s) = 0`).

---

## Testing Decisions (Keputusan Pengujian)

- **Karakteristik pengujian yang baik:** Pengujian berfokus pada perilaku eksternal sistem (input, perubahan status, dan output yang dihasilkan), bukan detail implementasi internal.
- **Titik pengujian (testing seams) yang diusulkan:**
  1. **Antarmuka web & endpoint HTTP/AJAX (Black Box & Security):** Satu titik uji utama untuk alur login/RBAC, CRUD master data, penyusun **Teaching Load**, **Validasi Pra-Jadwal**, pembuatan dan polling `ga_jobs`, edit manual, **Lock**, gate publikasi, serta ekspor Excel SIU dan PDF.
  2. **Antarmuka CLI mesin GA (Smoke & Benchmark 90-run):** Satu titik uji langsung untuk memverifikasi determinisme *seed*, konsistensi gen **Lock**, pencegahan H4 lintas fakultas, serta eksekusi benchmark 90-run (D1/D2/D3 × populasi 15/30/60 × *seed* 1–10).
- **Modul yang akan diuji:** Autentikasi & RBAC, Data Master, Penyusun **Teaching Load** (termasuk **Grup Tandem** & `perlu_dijadwalkan`), **Validasi Pra-Jadwal**, Engine GA & Worker CLI, Status & Gate Publikasi, Editor Manual & **Lock**, serta Modul Ekspor.
- **Rencana pengujian & ambang lulus:**
  - **Black Box Testing:** 100% skenario fungsi utama lulus tanpa error fatal.
  - **User Acceptance Testing (UAT):** Melibatkan 1 **Admin**, 1 **Operator Akademik**, dan minimal 2–3 **Pengelola Fakultas** dengan kuesioner Likert 1–5; target rata-rata `≥ 3,5` (`≥ 70%`).
  - **GA Performance Testing:** 90 run (3 skala data × 3 ukuran populasi × 10 *seed*) mencatat validitas jadwal, fitness progression, convergence behavior, dan runtime dalam statistik deskriptif.
- **Referensi pengujian sebelumnya (prior art):** Belum ada test suite otomatis di repositori karena proyek masih berada pada tahap rancangan (sebelum P1/P2). Pengujian awal direncanakan dimulai dari skrip CLI *smoke test* GA pada fase P4.

---

## Out of Scope (Di Luar Cakupan)

- Penjadwalan kegiatan akademik lain, termasuk ujian UTS dan UAS.
- Proses Kartu Rencana Studi (KRS) dan deteksi bentrok mahasiswa individual (karena aturan kontrak mata kuliah Universitas Klabat berbasis prasyarat dan kurikulum prodi).
- Integrasi API atau basis data langsung dengan SIU.
- Fitur **impor Excel** untuk data master maupun **Teaching Load** (ADR-0001).
- Alur status persetujuan eksternal Wakil Rektor I dan Komite Akademik di dalam aplikasi (ditunda untuk iterasi berikutnya).
- Kewajiban perbandingan kuantitatif antara hasil GA dan jadwal manual semester lalu maupun perbandingan dengan metode optimasi lain.
- Algoritma regenerasi parsial khusus (perubahan jadwal ditangani melalui **Penguncian Kelas (Lock)** + jalankan ulang GA atau edit manual tervalidasi).

---

## Further Notes (Catatan Tambahan)

- **Aturan akademik penting:** Mahasiswa dapat mengontrak mata kuliah lintas semester maupun lintas prodi selama prasyarat terpenuhi dan mata kuliah ada dalam kurikulum prodinya.
- **Data referensi saat ini:** Struktur **Teaching Load** mengacu pada dataset FILKOM (225 baris, 33 dosen, prodi IF/SI/DKV) termasuk pemisahan kelas non-reguler (Skripsi, MBKM, Magang, Independent Study).
- **Lingkungan pengembangan:** XAMPP 8.2.37 (Apache 2.4.72, PHP 8.2.37, MySQL versi terbaru paling stabil), Composer (PhpSpreadsheet, Dompdf versi terbaru paling stabil), Tailwind CSS v4 CLI & Node.js (versi terbaru paling stabil), dan deployment ke VPS IDCloudHost (Ubuntu 24.04 LTS, 2 vCPU, 2 GB RAM, 20 GB Disk; rencana swap 1–2 GB; dukungan PHP CLI worker diverifikasi saat setup VPS) dengan HTTPS.
- **Klaim manfaat skripsi:** Karena input akhir ke SIU tetap semi-otomatis lewat ekspor Excel berformat SIU, dokumen skripsi tidak menjanjikan penghapusan penuh waktu input manual ke SIU.

---

## Human Review (Peninjauan oleh Manusia)

Keputusan pemilik proyek telah dicatat pada 23 Desember 2026:

- **Daftar ruangan & pemetaan jenis ruangan:** Menggunakan sheet `RUANGAN` yang ada saat ini di `FILKOM_Teaching_Load.xlsx` sebagai seeder awal.
- **Batas default `max_load` per `Ket. Dosen`:** Menggunakan angka sementara FILKOM (`Tetap non-indeks` 17, `Indeks` 16, `Staf` 6); tetap dapat diubah/di-*override* per dosen.
- **Dataset seluruh fakultas (D3):** Menggunakan **dataset D3 sintetis** berbasis daftar resmi fakultas/prodi Unklab dengan pola diturunkan dari data FILKOM.
- **Rumus normalisasi soft constraint `S1–S5 ∈ [0,1]`:** Menggunakan rumus awal yang disepakati (dapat disesuaikan saat kalibrasi P1/uji data jika kurang sesuai).
- **Metadata proyek & lingkungan produksi:** Dosen pembimbing Semmy Willem Taju dan Stenly Richard Pungus; tenggat 23 April 2027 (4 bulan dari 23 Desember 2026); versi terbaru paling stabil untuk semua tools; VPS IDCloudHost (Ubuntu 24.04 LTS, 2 vCPU, 2 GB RAM, 20 GB Disk, rencana swap 1–2 GB).
- **Item tersisa untuk verifikasi saat setup:** Pastikan dukungan PHP CLI worker berjalan pada VPS IDCloudHost saat deployment, dan konfirmasikan titik pengujian (*testing seams*) saat memasuki fase implementasi pengujian.
