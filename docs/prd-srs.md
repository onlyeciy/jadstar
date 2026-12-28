# PRD: JADSTAR: Sistem Penjadwalan Mata Kuliah Otomatis Menggunakan Genetic Algorithm di Universitas Klabat [F001]

## 1. Latar Belakang dan Masalah

JADSTAR adalah sistem web yang menyusun jadwal mata kuliah Universitas Klabat secara otomatis dengan Genetic Algorithm (GA), menggantikan penyusunan manual di Microsoft Excel yang selama ini memakan waktu sekitar 1–2 minggu pada tahap penjadwalan (dari total alur ±1 bulan). [F002]

Proyek ini merupakan proposal skripsi pada mata kuliah Research Project 1, Program Studi Informatika, Fakultas Ilmu Komputer, yang dikerjakan oleh Prayshe Sabathini Ibrahim (NIM 105022210121) dan Jovanka Tangkilisan (NIM 105022210102), dengan dosen pembimbing Semmy Willem Taju dan Stenly Richard Pungus serta narasumber Prof. Ronny Hansje Walean (Wakil Rektor I) dan Rooswita M. A. Loing (Sekretaris Kantor Wakil Rektor). [F003] [F004] [F005] [F137]

Kedua narasumber menyebut penyusunan jadwal manual dan input satu per satu ke Sistem Informasi Unklab (SIU) sebagai proses yang paling menyita waktu. [F007]

Alur manual yang berjalan saat ini terdiri atas empat tahap dengan total waktu sekitar satu bulan: [F012]
- Kaprodi dan Dekan menyusun teaching load (1–2 minggu). [F008]
- Warek 1 memeriksa teaching load, lalu Komite Akademik memutuskannya. [F009]
- Fakultas mengusulkan teaching load yang disetujui di SIU. [F010]
- Sekretaris Warek 1 mengalokasikan ruangan, hari, dan jam secara manual di Excel, lalu memasukkannya ke menu scheduling SIU (1–2 minggu). [F011]

Kendala berulang pada proses manual: [F013] [F014] [F015] [F016] [F017] [F018]
- Kapasitas ruangan tidak cukup karena pendaftar melebihi estimasi pre-registration, sehingga jadwal dipindah di awal semester. [F013]
- Jadwal menumpuk pada jam 08.30–12.00 karena fakultas atau dosen menghindari jam 07.00. [F014]
- Kelas paralel dibuka atau digabung mendadak. [F015]
- Mata kuliah tandem dipakai bersama dua hingga empat program studi. [F016]
- Jadwal berubah setelah terbit: tukar ruangan, mata kuliah susulan, dan pergeseran jadwal agar mahasiswa tidak bentrok. [F017]
- Penyusunan **Teaching Load** berbasis spreadsheet rawan data tidak seragam (misalnya variasi penulisan kategori dosen, nama ruangan yang tidak selaras, serta penandaan kelas tandem yang hanya bergantung pada urutan baris) dan tidak memiliki validasi beban mengajar dosen maupun kelayakan ruang secara otomatis. [F018]

Karena kontrak mata kuliah mahasiswa tidak dibatasi paket semester maupun program studi selama prasyarat terpenuhi dan mata kuliah ada dalam kurikulum prodi, bentrok mahasiswa individual baru diketahui pada tahap KRS (di luar cakupan). [F019]

Karena integrasi langsung ke SIU berada di luar cakupan, JADSTAR tidak mengklaim menghapus seluruh waktu input manual ke SIU; efisiensi waktu difokuskan pada penyusunan **Teaching Load** interaktif di web, otomatisasi penyusunan jadwal dengan GA, serta ekspor Excel berformat SIU (mengisi kolom `Room`, `Day`, `Start`, `End` sesuai struktur Teaching Load). [F020]

## 2. Tujuan

- Merancang dan membangun sistem penjadwalan mata kuliah otomatis JADSTAR berbasis web di Universitas Klabat. [F021]
- Menerapkan Genetic Algorithm di dalam JADSTAR untuk menghasilkan jadwal mata kuliah yang valid (`H(s) = 0`) serta mengevaluasi performa algoritmanya pada tiga skala data. [F022]

## 3. Metrik Keberhasilan

- Black Box Testing: 100% skenario fungsi utama lulus tanpa error fatal pada tabel skenario *input → output diharapkan → Lulus/Gagal*. [F023]
- User Acceptance Testing (UAT): melibatkan 1 **Admin**, 1 **Operator Akademik** (Sekretaris Warek I), dan minimal 2–3 **Pengelola Fakultas** (perwakilan Kaprodi/Dekan) dengan kuesioner skala Likert 1–5 (fungsionalitas, kemudahan pakai, kesesuaian alur, kejelasan laporan) dan catatan feedback kualitatif; ambang lulus rata-rata ≥ 3,5 (≥ 70%). [F024] [F025]
- GA Performance Testing pada 3 skala data (D1 satu prodi, D2 satu fakultas, D3 seluruh fakultas) × 3 ukuran populasi (15, 30, 60) × 10 pengulangan (*seed* 1–10) = 90 run: [F026]
  - Validitas jadwal: nilai fitness, pelanggaran hard constraint, penalti soft constraint, dan tingkat keberhasilan (% run dengan `H(s) = 0`). [F027]
  - Fitness progression: fitness terbaik dan rata-rata populasi per generasi. [F028]
  - Convergence behavior: generasi saat jadwal valid pertama muncul, generasi saat fitness berhenti membaik, dan alasan berhenti. [F029]
  - Runtime dari inisialisasi hingga jadwal terbaik. [F030]

## 4. Pengguna dan Pemangku Kepentingan

| Peran / Pemangku Kepentingan | Tanggung Jawab | Sumber |
| --- | --- | --- |
| **Admin** | Memelihara sistem dan mengelola akun pengguna untuk seluruh peran. | [F031] |
| **Operator Akademik** | Staf Kantor Wakil Rektor I (Sekretaris Wakil Rektor I) yang mengelola data master, memverifikasi kelengkapan **Teaching Load**, mengatur constraint, menjalankan **Validasi Pra-Jadwal** dan Genetic Algorithm, melakukan penyesuaian akhir, serta mempublikasikan dan mengekspor jadwal. | [F032] |
| **Pengelola Fakultas** | Peran gabungan untuk Kaprodi dan Dekan yang menyusun dan mengajukan **Teaching Load** fakultasnya secara interaktif di web. | [F033] |
| Wakil Rektor I dan Komite Akademik | Berperan dalam proses persetujuan **Teaching Load** di luar sistem tanpa akun login di JADSTAR. | [F034] |

## 5. Ruang Lingkup

- Login berbasis peran untuk **Admin**, **Pengelola Fakultas**, dan **Operator Akademik**. [F035]
- Pengelolaan data master oleh **Operator Akademik** (fakultas, program studi, semester `0–9+`, kurikulum, dosen termasuk `Ket. Dosen`, **Batas Beban Mengajar** default per kategori serta override opsional per individu dosen beserta catatan jabatan/tugas, dosen *placeholder* sementara, **Preferensi Dosen** opsional, mata kuliah, ruangan & jenis ruangan, **Slot Waktu** resmi Unklab). [F036]
- Penyusunan **Teaching Load** secara interaktif langsung di web oleh **Pengelola Fakultas** (pilih kurikulum, pilih mata kuliah, atur paralel, **Grup Tandem** (`tandem_group_id`), **Pola Sesi**, `estimasi_peserta`, `kebutuhan_jenis_ruangan`, flag `perlu_dijadwalkan`, tetapkan dosen dengan hitung **Total Load** otomatis real-time, lalu ajukan melalui siklus **Draft Teaching Load** → **Diajukan** → **Terverifikasi**). [F037]
- Pengaturan hard constraint (H1–H11) dan soft constraint (S1–S5) dengan bobot yang dapat dikonfigurasi. [F038]
- **Validasi Pra-Jadwal** (*Pre-flight Check*) sebelum GA dijalankan. [F039]
- Pembuatan jadwal otomatis dengan GA melalui proses latar belakang (PHP CLI worker + tabel `ga_jobs` + polling progres). [F040]
- Evaluasi dan validasi jadwal dengan status **Feasible**, **Feasible with Warnings**, atau **Not Feasible** (disimpan sebagai **Draft Jadwal**, tidak boleh dipublikasikan). [F041]
- Edit manual tervalidasi real-time dan **Penguncian Kelas (Lock)** untuk menangani perubahan jadwal pasca-terbit atau saat GA dijalankan ulang. [F042]
- Publikasi jadwal per fakultas, program studi, dosen, mata kuliah, ruangan, dan waktu, serta laporan PDF dan Excel berformat SIU. [F043]

## 6. Di Luar Lingkup

- Penjadwalan kegiatan akademik lain, termasuk ujian UTS dan UAS. [F044]
- Perbandingan GA dengan metode optimasi lain maupun kewajiban perbandingan kuantitatif terhadap jadwal manual semester lalu *(opsional jika data tersedia)*. [F045]
- Proses Kartu Rencana Studi (KRS) dan deteksi bentrok mahasiswa individual. [F046]
- Integrasi API atau basis data langsung dengan SIU. [F047]
- Impor Excel data master maupun **Teaching Load** (dihapus agar sistem lebih sederhana; penyusunan dilakukan langsung secara interaktif di web). [F048]
- Alur status persetujuan eksternal Wakil Rektor I dan Komite Akademik *(ditunda untuk iterasi berikutnya)*. [F049]
- Algoritma regenerasi parsial khusus (kebutuhan perubahan ditangani melalui **Penguncian Kelas (Lock)** + jalankan ulang GA atau edit manual tervalidasi). [F050]

## 7. Kebutuhan Produk

| ID | Kebutuhan | Prioritas | Sumber |
| --- | --- | --- | --- |
| PR-001 | Pengguna (**Admin**, **Operator Akademik**, **Pengelola Fakultas**) dapat masuk ke sistem menggunakan kredensial yang valid untuk mengakses dashboard dan fitur sesuai peran. | Tinggi | [F064] [F140] |
| PR-002 | **Admin** dapat membuat, melihat, mengubah, dan menonaktifkan akun pengguna untuk seluruh peran. | Tinggi | [F065] [F140] |
| PR-003 | Pengguna sistem dapat keluar dari sesi dengan aman dan ditolak saat mencoba mengakses halaman peran lain. | Tinggi | [F066] [F140] |
| PR-004 | **Operator Akademik** dapat mengelola data fakultas, program studi, semester (`0–9+` atau kosong), kurikulum, dan mata kuliah. | Tinggi | [F067] [F140] |
| PR-005 | **Operator Akademik** dapat mengelola data dosen beserta kategori `Ket. Dosen` baku (`Indeks`, `Tetap non-indeks`, `Staf`), **Batas Beban Mengajar** default per kategori, serta *override* batas beban mengajar opsional per individu dosen beserta catatannya. | Tinggi | [F068] [F140] |
| PR-006 | **Operator Akademik** dapat menambahkan dan mengelola **Preferensi Dosen** (waktu dan ruangan yang diharapkan) secara opsional. | Tinggi | [F069] [F140] |
| PR-007 | **Operator Akademik** dapat mengelola data ruangan, jenis ruangan, kapasitas, dan blokir ketersediaan ruangan pada **Slot Waktu** tertentu. | Tinggi | [F070] [F140] |
| PR-008 | **Operator Akademik** dapat mengelola tabel master **Slot Waktu** resmi Universitas Klabat (termasuk jeda persiapan dan absensi 10 menit di awal jam kelas) untuk seluruh durasi **Pola Sesi** (1; 1,5; 2; dan 2,5 jam). | Tinggi | [F071] [F140] |
| PR-009 | **Pengelola Fakultas** dapat menyusun **Teaching Load** fakultasnya secara interaktif langsung di web dengan memilih kurikulum sehingga program studi terisi otomatis. | Tinggi | [F072] [F140] |
| PR-010 | **Pengelola Fakultas** dapat menentukan kelas paralel, `estimasi_peserta`, `kebutuhan_jenis_ruangan`, dan **Pola Sesi** (1–6 SKS sesuai buku panduan akademik) pada setiap baris **Teaching Load**. | Tinggi | [F073] [F140] |
| PR-011 | **Pengelola Fakultas** dapat menandai kelas non-reguler (seperti Skripsi, MBKM, Magang, dan Independent Study) dengan flag `perlu_dijadwalkan = Tidak`. | Tinggi | [F074] [F140] |
| PR-012 | **Pengelola Fakultas** dapat membentuk **Grup Tandem** secara eksplisit lintas 2–4 program studi (termasuk mata kuliah dengan kode atau nama berbeda). | Tinggi | [F075] [F140] |
| PR-013 | **Pengelola Fakultas** dapat menambahkan dosen *placeholder* sementara pada sebuah kelas dan menggantinya dengan dosen definitif tanpa menghapus data kelas. | Tinggi | [F076] [F140] |
| PR-014 | **Pengelola Fakultas** dapat melihat perhitungan **Total Load** dosen secara real-time beserta peringatan jika beban mengajar melebihi `max_load` kategorinya (H11). | Tinggi | [F077] [F140] |
| PR-015 | **Pengelola Fakultas** dapat mengajukan **Teaching Load** fakultas yang telah selesai disusun (**Draft Teaching Load** → `Diajukan`). | Tinggi | [F078] [F140] |
| PR-016 | **Operator Akademik** dapat memeriksa kelengkapan **Teaching Load** yang diajukan dan mengubah statusnya menjadi `Terverifikasi`. | Tinggi | [F079] [F140] |
| PR-017 | **Operator Akademik** dapat mengatur bobot soft constraint (S1–S5), **Ambang Peringatan** (`ambang_warning`, default `0,30`), bobot penalti hard constraint (`W_H`, default `10`), serta parameter GA (ukuran populasi, crossover, mutasi, batas generasi, seed). | Tinggi | [F080] [F140] |
| PR-018 | **Operator Akademik** dapat menjalankan **Validasi Pra-Jadwal** secara manual (maupun otomatis saat menekan tombol buat jadwal). | Tinggi | [F081] [F140] |
| PR-019 | Sistem menahan eksekusi GA jika ditemukan *blocker* kritis pada **Validasi Pra-Jadwal**, namun tetap mengizinkan *override* khusus untuk pelanggaran H11 dengan pencatatan log. | Tinggi | [F082] [F140] |
| PR-020 | **Operator Akademik** dapat menjalankan pembuatan jadwal otomatis berbasis GA untuk seluruh fakultas dalam satu proses latar belakang tanpa terputus batas waktu HTTP. | Tinggi | [F083] [F140] |
| PR-021 | **Operator Akademik** dapat memantau progres eksekusi GA secara langsung (status job, generasi saat ini, fitness terbaik, dan jumlah pelanggaran hard constraint). | Tinggi | [F084] [F140] |
| PR-022 | Sistem mengklasifikasikan hasil terbaik (*best-so-far*) ke dalam status **Feasible**, **Feasible with Warnings**, atau **Not Feasible**. | Tinggi | [F085] [F140] |
| PR-023 | Sistem tetap menyimpan hasil berstatus **Not Feasible** sebagai **Draft Jadwal** beserta daftar konflik per hard constraint. | Tinggi | [F086] [F140] |
| PR-024 | **Operator Akademik** dapat mengedit alokasi ruangan atau **Slot Waktu** suatu kelas secara manual dengan pemeriksaan konflik real-time. | Tinggi | [F087] [F140] |
| PR-025 | **Operator Akademik** dapat memberi tanda **Penguncian Kelas (Lock)** pada kelas yang alokasinya sudah tepat dan menjalankan ulang GA hanya untuk kelas yang tidak dikunci. | Tinggi | [F088] [F140] |
| PR-026 | **Operator Akademik** dapat mempublikasikan jadwal hanya jika statusnya **Feasible** atau **Feasible with Warnings** (`H(s) = 0`). | Tinggi | [F089] [F140] |
| PR-027 | **Operator Akademik** dapat melihat dan memfilter jadwal berdasarkan fakultas, program studi, dosen, mata kuliah, ruangan, dan **Slot Waktu**. | Tinggi | [F090] [F140] |
| PR-028 | **Operator Akademik** dapat mengekspor jadwal yang sudah valid (`H(s) = 0`) ke format Excel berformat SIU (mengisi kolom `Room`, `Day`, `Start`, `End` sesuai struktur **Teaching Load**) dan PDF. | Tinggi | [F091] [F140] |

## 8. Batasan, Asumsi, Ketergantungan

- **Batasan akses SIU:** Integrasi langsung ke SIU ditolak karena tidak ada akses API/basis data SIU dan berada di luar kendali tim penelitian. [F125]
- **Ketergantungan hosting:** Hosting VPS harus mengizinkan eksekusi proses PHP CLI dari server; dukungan PHP CLI worker pada VPS IDCloudHost masih perlu diverifikasi saat setup VPS. [F119] [F129]
- **Ketergantungan data ruangan:** Diputuskan menggunakan sheet `RUANGAN` pada `FILKOM_Teaching_Load.xlsx` yang ada sekarang sebagai seeder awal dengan penamaan diselaraskan; pembaruan nama/kapasitas terbaru dapat dilakukan kapan saja di data master. [F117]
- **Ketergantungan data D3:** Diputuskan menggunakan dataset D3 sintetis berbasis daftar resmi jumlah dan nama fakultas/prodi Unklab (pola diturunkan dari data FILKOM) untuk kalibrasi dan benchmark 90-run, dengan pengungkapan transparan pada laporan skripsi. [F118]
- **Ketergantungan kalibrasi normalisasi:** Rumus normalisasi awal `S1–S5 ∈ [0,1]` telah disepakati dan tetap dapat disesuaikan saat kalibrasi P1/uji data jika kurang sesuai. [F133] [F141]
- **Batasan klaim skripsi:** Karena baseline jadwal manual tidak diwajibkan, rumusan masalah, tujuan, dan kesimpulan tidak menjanjikan klaim *"lebih optimal/efisien daripada proses manual"* secara kuantitatif. [F120]
- **Asumsi:** Data `pre-registration` selalu tersedia untuk mengisi `estimasi_peserta`. [F139]

## 9. Jadwal

Tenggat proyek 4 bulan dari 23 Desember 2026 (23 April 2027). [F138]

Status saat ini: tahap fondasi repo & desain (revisi 23 Desember 2026); repo Git, XAMPP, Composer (PhpSpreadsheet, Dompdf), dan Tailwind v4 CLI sudah disiapkan, serta contoh **Teaching Load** FILKOM sudah dianalisis. [F121]

Metode pengembangan menggunakan Prototype: Communication, Quick Planning, Modeling Quick Design, Construction of Prototype, Deployment Delivery and Feedback. [F006]

## 10. Risiko

- Daftar ruangan terbaru Unklab belum diterima (non-blocking untuk P1–P5); diputuskan menggunakan sheet `RUANGAN` pada `FILKOM_Teaching_Load.xlsx` yang ada sekarang sebagai seeder awal. [F117]
- Dataset pengujian skala seluruh fakultas (D3) diputuskan menggunakan dataset D3 sintetis berbasis daftar resmi jumlah dan nama fakultas/prodi Unklab. [F118]
- Default awal `Ket. Dosen` memakai angka sementara FILKOM (`Tetap non-indeks` 17, `Indeks` 16, `Staf` 6) dan dapat diubah atau di-*override* per dosen oleh **Operator Akademik**; dukungan PHP CLI worker pada VPS IDCloudHost masih perlu diverifikasi saat setup VPS. [F119]
- Risiko pertanyaan sidang terkait perbandingan manual karena baseline jadwal manual tidak diwajibkan. [F120]

## Konflik Antar Sumber

Tidak ada konflik antar sumber yang tersisa (`KON-01` telah diselesaikan dengan menyelaraskan `SPEC.md` mengikuti tabel **Pola Sesi** pada `project_brief.md`). [F106] [F107]

## Pertanyaan Terbuka

Tidak ada pertanyaan terbuka yang tersisa (`TBD-01` sampai `TBD-13` telah dijawab pemilik proyek dan dicatat di `project_brief.md` serta `SPEC.md`; verifikasi teknis dukungan PHP CLI worker dilakukan saat setup VPS IDCloudHost). [F115] [F117] [F118] [F119] [F133] [F137] [F138] [F139] [F140] [F141] [F142] [F143] [F144] [F145] [F146] [F147] [F148] [F149] [F150] [F151] [F152] [F153] [F154]

---

# SRS: JADSTAR: Sistem Penjadwalan Mata Kuliah Otomatis Menggunakan Genetic Algorithm di Universitas Klabat [F001]

## 1. Tujuan dan Cakupan

SRS ini merinci kebutuhan perangkat lunak JADSTAR: sistem web penjadwalan mata kuliah otomatis berbasis Genetic Algorithm di Universitas Klabat untuk menggantikan penyusunan jadwal manual di Microsoft Excel (1–2 minggu pada tahap penjadwalan dari total alur ±1 bulan). [F001] [F002]

Cakupan meliputi autentikasi berbasis peran, pengelolaan data master, penyusunan **Teaching Load** interaktif di web, konfigurasi constraint (H1–H11 dan S1–S5), **Validasi Pra-Jadwal**, eksekusi GA asinkron melalui PHP CLI worker, evaluasi status jadwal (**Feasible**, **Feasible with Warnings**, **Not Feasible**), edit manual tervalidasi real-time, **Penguncian Kelas (Lock)**, publikasi, serta ekspor PDF dan Excel berformat SIU. [F035] [F036] [F037] [F038] [F039] [F040] [F041] [F042] [F043]

Di luar cakupan: jadwal ujian UTS/UAS, proses KRS dan deteksi bentrok mahasiswa individual, integrasi API/basis data langsung dengan SIU, impor Excel, alur persetujuan eksternal Wakil Rektor I dan Komite Akademik, serta algoritma regenerasi parsial khusus. [F044] [F046] [F047] [F048] [F049] [F050]

## 2. Istilah dan Definisi

- **Admin**: Pengguna yang memelihara sistem dan mengelola akun pengguna untuk seluruh peran. [F031]
- **Operator Akademik**: Staf Kantor Wakil Rektor I (Sekretaris Wakil Rektor I) yang mengelola data master, memverifikasi kelengkapan **Teaching Load**, mengatur constraint, menjalankan **Validasi Pra-Jadwal** dan Genetic Algorithm, melakukan penyesuaian akhir, serta mempublikasikan dan mengekspor jadwal. [F032]
- **Pengelola Fakultas**: Peran gabungan untuk Kaprodi dan Dekan yang menyusun dan mengajukan **Teaching Load** fakultasnya secara interaktif di web. [F033]
- **Teaching Load**: Daftar penawaran kelas mata kuliah untuk satu semester dari satu fakultas beserta dosen pengampu, jumlah SKS, kelas paralel, estimasi peserta (dari pre-registration akhir semester sebelumnya atau input manual untuk kelas baru/susulan), kebutuhan jenis ruangan, **Pola Sesi**, status `perlu_dijadwalkan`, dan beban mengajar dosen. Melalui siklus **Draft Teaching Load** → `Diajukan` → `Terverifikasi`. [F051]
- **Batas Beban Mengajar**: Batas maksimum total beban SKS seorang dosen dalam satu semester yang mengikuti nilai default kategori `Ket. Dosen` (`Indeks`, `Tetap non-indeks`, atau `Staf`), atau nilai khusus yang ditetapkan **Operator Akademik** bagi dosen dengan jabatan struktural maupun tugas tertentu. [F052]
- **Grup Tandem**: Sekelompok baris **Teaching Load** (umumnya lintas 2–4 prodi) yang diajarkan bersama oleh dosen yang sama pada ruang dan **Slot Waktu** yang sama, meskipun kode atau nama mata kuliahnya berbeda. [F053]
- **Pola Sesi**: Kombinasi jumlah pertemuan per minggu dan durasi per pertemuan yang dipilih untuk satu kelas pada **Teaching Load** sesuai buku panduan akademik (misalnya 3 SKS dapat berupa 1×2 jam atau 2×1,5 jam). [F054]
- **Slot Waktu**: Blok waktu resmi yang didefinisikan pada data master untuk satu sesi perkuliahan, mencakup jeda persiapan dan absensi 10 menit di awal jam kelas (misalnya blok 1,5 jam / 90 menit: `07.00–07.10` persiapan dan absensi, lalu `07.10–08.30` sesi pembelajaran). [F055]
- **Preferensi Dosen**: Catatan opsional waktu dan ruangan yang diharapkan seorang dosen untuk perhitungan penalti soft constraint; jika kosong tidak menimbulkan penalti. [F056]
- **Penguncian Kelas (Lock)**: Tanda pada satu kelas yang sudah dijadwalkan agar alokasi ruang dan waktunya tidak diubah saat Genetic Algorithm dijalankan ulang. [F057]
- **Validasi Pra-Jadwal**: Pemeriksaan deterministik terhadap kelengkapan dan kelayakan kasar data **Teaching Load**, ruangan, **Slot Waktu**, serta beban dosen sebelum Genetic Algorithm dijalankan. [F058]
- **SIU (Sistem Informasi Unklab)**: Sistem informasi akademik resmi Universitas Klabat di luar ruang lingkup integrasi langsung JADSTAR, tempat jadwal akhir dimasukkan oleh **Operator Akademik**. [F155]
- **Ekspor Excel Berformat SIU**: Berkas keluaran jadwal tervalidasi (`H(s) = 0`) yang mengikuti struktur kolom **Teaching Load** dengan pengisian `Room`, `Day`, `Start`, dan `End` sebagai jembatan semi-otomatis ke **SIU (Sistem Informasi Unklab)**. [F156]
- **Pre-registration**: Data prakiraan jumlah pendaftar mata kuliah dari akhir semester sebelumnya yang menjadi dasar pengisian estimasi peserta pada **Teaching Load**. [F157]
- **Total Load**: Jumlah keseluruhan beban SKS mengajar seorang dosen dalam satu semester pada **Teaching Load**, mencakup kelas reguler maupun **Kelas Non-Reguler**. [F158]
- **Kelas Non-Reguler**: Penawaran mata kuliah yang tidak memerlukan alokasi ruang dan **Slot Waktu** kelas reguler (seperti Skripsi, MBKM, Magang, dan Independent Study), sehingga tetap dihitung dalam **Total Load** dosen tetapi dikecualikan dari penjadwalan otomatis. [F159]
- **Dosen Placeholder**: Entri dosen sementara pada baris **Teaching Load** ketika pengampu definitif belum ditetapkan, sehingga penyusunan tetap dapat berlanjut dan dapat diganti tanpa menghapus data kelas. [F160]
- **Override Beban Mengajar**: Keputusan pengecualian oleh **Operator Akademik** pada tahap **Validasi Pra-Jadwal** untuk tetap menjalankan penjadwalan meskipun seorang dosen melampaui **Batas Beban Mengajar** efektifnya, dengan pencatatan alasan sebagai jejak audit. [F161]
- **Ambang Peringatan**: Batas maksimum penalti soft constraint yang memisahkan status jadwal **Feasible** dan **Feasible with Warnings** ketika seluruh hard constraint sudah terpenuhi. [F162]
- **Feasible**: Status jadwal yang memenuhi seluruh hard constraint (`H(s) = 0`) dengan penalti soft constraint di bawah atau sama dengan **Ambang Peringatan** (`S(s) ≤ ambang_warning`); layak langsung dipublikasikan. [F059]
- **Feasible with Warnings**: Status jadwal yang memenuhi seluruh hard constraint (`H(s) = 0`) tetapi memiliki penalti soft constraint di atas **Ambang Peringatan** (`S(s) > ambang_warning`); tetap layak dipublikasikan setelah ditinjau **Operator Akademik**. [F060]
- **Draft Teaching Load**: Status awal **Teaching Load** yang masih disusun oleh **Pengelola Fakultas** sebelum diajukan untuk diverifikasi **Operator Akademik**. [F061]
- **Diajukan**: Status **Teaching Load** yang telah dikirim oleh **Pengelola Fakultas** untuk diperiksa kelengkapannya oleh **Operator Akademik** dan terkunci dari pengubahan bebas. [F163]
- **Terverifikasi**: Status **Teaching Load** yang telah diperiksa dan disetujui kelengkapannya oleh **Operator Akademik**, sehingga layak masuk ke **Validasi Pra-Jadwal** dan penjadwalan otomatis. [F164]
- **Draft Jadwal**: Status penyimpanan jadwal yang belum dipublikasikan (termasuk hasil **Not Feasible**) agar dapat diperbaiki manual atau dijadwalkan ulang sebelum memenuhi `H(s) = 0`. [F062]
- **Not Feasible**: Status jadwal yang masih melanggar satu atau lebih hard constraint (`H(s) > 0`); disimpan sebagai **Draft Jadwal** agar dapat diperbaiki manual atau dijadwalkan ulang dengan **Penguncian Kelas (Lock)**, dan tidak boleh dipublikasikan sebelum `H(s) = 0`. [F063]

## 3. Deskripsi Umum (perspektif produk, kelas pengguna, lingkungan operasi)

- **Perspektif produk:** Aplikasi web **Modular Monolith** menggunakan **custom PHP MVC** (tanpa framework pihak ketiga) dengan worker GA berbasis PHP CLI, database MySQL, dan jembatan semi-otomatis **Ekspor Excel Berformat SIU** tanpa integrasi langsung ke SIU dan tanpa impor Excel. [F092] [F094] [F124] [F127] [F165]
- **Kelas pengguna:** Tiga peran dalam sistem (**Admin**, **Operator Akademik**, **Pengelola Fakultas**) dengan hak akses berbasis peran; Wakil Rektor I dan Komite Akademik tidak memiliki akun login di JADSTAR. [F031] [F032] [F033] [F034] [F035]
- **Lingkungan operasi:** Desain Figma 126.11.7; Backend PHP 8.2.37; Frontend HTML5, CSS3, ES2025 (Vanilla JS + Fetch API); Tailwind CSS (Tailwind CLI) v4 (versi terbaru yang paling stabil; Node.js versi terbaru yang paling stabil); PhpSpreadsheet & Dompdf (versi terbaru yang paling stabil); MySQL (versi terbaru yang paling stabil); Apache HTTP Server 2.4.72; server lokal XAMPP 8.2.37; server produksi VPS IDCloudHost (Ubuntu 24.04 LTS, 2 vCPU, 2 GB RAM, 20 GB Disk; rencana swap 1–2 GB; dukungan PHP CLI worker diverifikasi saat setup VPS) dengan HTTPS, domain, dan SSL. [F115] [F123] [F129]
- **Perangkat keras pengembangan:** Acer Aspire A315-23, AMD Ryzen 3 3250U (2,60 GHz), RAM 8 GB, AMD Radeon Vega 3. [F116]

## 4. Kebutuhan Fungsional

| ID | Kebutuhan | Kriteria Penerimaan | Sumber |
| --- | --- | --- | --- |
| FR-001 | Autentikasi masuk bagi **Admin**, **Operator Akademik**, dan **Pengelola Fakultas** (terkait PR-001). | Pengguna dengan kredensial valid dapat mengakses dashboard dan fitur sesuai peran. | [F064] |
| FR-002 | Manajemen akun pengguna (buat, lihat, ubah, nonaktifkan) untuk seluruh peran oleh **Admin** (terkait PR-002). | **Admin** dapat membuat akun baru dengan role valid dan password ter-hash, melihat daftar akun, mengubah data/role, serta menonaktifkan akun; akun nonaktif ditolak saat login. | [F065] [F144] |
| FR-003 | Keluar sesi dan penolakan akses halaman peran lain (terkait PR-003). | Pengguna ditolak saat mencoba mengakses halaman peran lain. | [F066] |
| FR-004 | Pengelolaan data master fakultas, program studi, semester (`0–9+` atau kosong), kurikulum, dan mata kuliah oleh **Operator Akademik** (terkait PR-004). | **Operator Akademik** dapat tambah/lihat/ubah/hapus data; input semester menerima `0–9+` atau kosong; kode unik divalidasi (tidak duplikat); data yang sedang dipakai **Teaching Load** tidak dapat dihapus sembarangan. | [F067] [F145] |
| FR-005 | Pengelolaan data dosen beserta kategori `Ket. Dosen` baku (`Indeks`, `Tetap non-indeks`, `Staf`), **Batas Beban Mengajar** default per kategori, serta override opsional per individu dosen (`max_load_override` + `catatan_load`) (terkait PR-005). | Batas efektif dihitung dengan `COALESCE(max_load_override, max_load_default)`. | [F068] [F103] |
| FR-006 | Pengelolaan **Preferensi Dosen** (waktu dan ruangan yang diharapkan) secara opsional (terkait PR-006). | Jika dikosongkan, tidak menimbulkan penalti soft constraint. | [F056] [F069] |
| FR-007 | Pengelolaan data ruangan, jenis ruangan, kapasitas, dan blokir ketersediaan ruangan pada **Slot Waktu** tertentu (terkait PR-007). | **Operator Akademik** dapat menyimpan ruangan dengan kapasitas numerik `> 0`, memilih jenis ruangan baku, serta memblokir ruangan pada **Slot Waktu** tertentu; blokir tersimpan dan terbaca oleh evaluator H7. | [F070] [F146] |
| FR-008 | Pengelolaan tabel master **Slot Waktu** resmi Universitas Klabat termasuk jeda persiapan dan absensi 10 menit di awal jam kelas untuk durasi **Pola Sesi** 1; 1,5; 2; dan 2,5 jam (terkait PR-008). | Contoh blok 1,5 jam / 90 menit: `07.00–07.10` persiapan dan absensi, lalu `07.10–08.30` sesi pembelajaran. | [F055] [F071] |
| FR-009 | Penyusunan **Teaching Load** interaktif di web dengan pemilihan kurikulum yang mengisi program studi secara otomatis (terkait PR-009). | Saat **Pengelola Fakultas** memilih kurikulum pada form **Teaching Load**, kolom program studi terisi otomatis sesuai relasi kurikulum dan hanya menampilkan mata kuliah yang sesuai. | [F072] [F147] |
| FR-010 | Pengaturan kelas paralel, `estimasi_peserta`, `kebutuhan_jenis_ruangan`, dan **Pola Sesi** (1–6 SKS) pada setiap baris **Teaching Load** (terkait PR-010). | Baris **Teaching Load** hanya tersimpan bila `estimasi_peserta` numerik (`≥ 0`), `kebutuhan_jenis_ruangan` valid, dan **Pola Sesi** sesuai tabel resmi (1–6 SKS). | [F073] [F148] |
| FR-011 | Penandaan kelas non-reguler (Skripsi, MBKM, Magang, Independent Study) dengan flag `perlu_dijadwalkan = Tidak` (terkait PR-011). | Beban mengajar dosen tetap dihitung, tetapi kelas tidak masuk kromosom GA. | [F074] [F104] |
| FR-012 | Pembentukan **Grup Tandem** eksplisit lintas 2–4 program studi termasuk mata kuliah dengan kode atau nama berbeda (terkait PR-012). | Kelas gabungan menempati ruang dan **Slot Waktu** yang sama (H3). | [F053] [F075] [F112] |
| FR-013 | Penambahan **Dosen Placeholder** sementara dan penggantian ke dosen definitif tanpa menghapus data kelas (terkait PR-013). | Kelas dapat disimpan dengan **Dosen Placeholder** sementara; saat diganti ke dosen definitif, seluruh atribut kelas (SKS, peserta, **Pola Sesi**, **Grup Tandem**) tetap utuh dan **Total Load** terhitung ulang otomatis. | [F076] [F149] |
| FR-014 | Perhitungan **Total Load** dosen secara real-time beserta peringatan jika melebihi `max_load` (H11) (terkait PR-014). | Setiap tambah/ubah/hapus kelas pada dosen langsung memperbarui nilai **Total Load** di tampilan; jika melebihi **Batas Beban Mengajar** efektif, indikator peringatan H11 langsung tampil. | [F077] [F150] |
| FR-015 | Pengajuan **Teaching Load** oleh **Pengelola Fakultas** (**Draft Teaching Load** → `Diajukan`) (terkait PR-015). | Tombol ajukan hanya berhasil jika minimal ada 1 baris kelas dan atribut wajib lengkap; setelah status berubah ke `Diajukan`, data terkunci dari pengubahan bebas oleh **Pengelola Fakultas** (kecuali dikembalikan). | [F078] [F151] |
| FR-016 | Verifikasi kelengkapan **Teaching Load** oleh **Operator Akademik** (`Diajukan` → `Terverifikasi`) (terkait PR-016). | **Operator Akademik** dapat melihat daftar **Teaching Load** berstatus `Diajukan`, memeriksa kelengkapan, lalu mengubah status ke `Terverifikasi`; hanya data `Terverifikasi` yang diproses oleh **Validasi Pra-Jadwal** dan GA. | [F079] [F152] |
| FR-017 | Konfigurasi bobot soft constraint (S1–S5), **Ambang Peringatan** (`ambang_warning`, default `0,30`), `W_H` (default `10`), dan parameter GA (ukuran populasi, crossover, mutasi, batas generasi, seed) (terkait PR-017). | Bobot awal: preferensi waktu dosen (`0,20`), preferensi ruangan dosen (`0,25`), kepadatan jadwal dosen (`0,20`), distribusi jadwal dosen (`0,15`), dan distribusi mata kuliah (`0,20`). | [F080] [F113] |
| FR-018 | Pelaksanaan **Validasi Pra-Jadwal** manual dan otomatis sebelum pembuatan job GA (terkait PR-018). | Memeriksa kelengkapan atribut wajib kelas dengan `perlu_dijadwalkan = Ya`, kecukupan kasar kapasitas ruangan, H11, dan total jam mengajar dosen terhadap **Slot Waktu** tersedia. | [F081] |
| FR-019 | Penahanan eksekusi GA saat ditemukan *blocker* kritis pada **Validasi Pra-Jadwal**, dengan opsi *override* khusus pelanggaran H11 disertai pencatatan log (terkait PR-019). | Pelanggaran H11 tetap tercatat jika di-*override* **Operator Akademik**. | [F082] [F135] |
| FR-020 | Eksekusi GA asinkron melalui PHP CLI worker untuk seluruh fakultas dalam satu run melalui tabel `ga_jobs` (terkait PR-020). | Bentrok dosen lintas fakultas terdeteksi; tidak terputus batas waktu HTTP. | [F083] [F095] [F127] |
| FR-021 | Pemantauan progres eksekusi GA via polling AJAX (Fetch API) (terkait PR-021). | Menampilkan status job, generasi saat ini, fitness terbaik, dan jumlah pelanggaran hard constraint. | [F084] [F096] |
| FR-022 | Evaluasi dan klasifikasi hasil terbaik (*best-so-far*) menggunakan `f(s) = W_H * H(s) + S(s)` (`W_H = 10`) dan `Fitness(s) = 1 / (1 + f(s))` (terkait PR-022). | **Feasible**: `H(s) = 0` dan `S(s) ≤ ambang_warning` (default `0,30`); **Feasible with Warnings**: `H(s) = 0` dan `S(s) > ambang_warning`; **Not Feasible**: `H(s) > 0`. | [F085] [F109] [F110] [F134] |
| FR-023 | Penyimpanan hasil berstatus **Not Feasible** sebagai **Draft Jadwal** beserta daftar konflik per hard constraint (terkait PR-023). | Status **Not Feasible** wajib menampilkan daftar konflik per hard constraint. | [F086] [F132] |
| FR-024 | Edit manual alokasi ruangan atau **Slot Waktu** suatu kelas dengan pemeriksaan konflik real-time (terkait PR-024). | Saat **Operator Akademik** memindahkan ruangan atau **Slot Waktu** kelas, sistem langsung menampilkan status konflik (H3–H10) sebelum perubahan disimpan, lalu memperbarui status jadwal (**Feasible** / **Feasible with Warnings** / **Not Feasible**). | [F087] [F153] |
| FR-025 | Penandaan **Penguncian Kelas (Lock)** dan eksekusi ulang GA hanya untuk kelas yang tidak dikunci (terkait PR-025). | Gen berstatus **Lock** dibekukan pada inisialisasi, crossover, mutasi, dan repair. | [F088] [F098] |
| FR-026 | Gate publikasi jadwal hanya pada status **Feasible** atau **Feasible with Warnings** (`H(s) = 0`) (terkait PR-026). | Publikasi diblokir bila status **Not Feasible** (`H(s) > 0`). | [F089] [F097] [F131] |
| FR-027 | Tampilan dan filter jadwal berdasarkan fakultas, program studi, dosen, mata kuliah, ruangan, dan **Slot Waktu** (terkait PR-027). | Jadwal dapat difilter menurut fakultas, prodi, dosen, mata kuliah, ruangan, dan **Slot Waktu** (dapat dikombinasikan); hasil yang tampil hanya baris yang cocok dengan seluruh filter aktif. | [F090] [F154] |
| FR-028 | Ekspor Excel berformat SIU (PhpSpreadsheet) dan laporan PDF (Dompdf) untuk jadwal yang valid (`H(s) = 0`) (terkait PR-028). | Ekspor Excel mengisi kolom `Room`, `Day`, `Start`, `End` sesuai struktur **Teaching Load**; ekspor resmi diblokir bila `H(s) > 0`. | [F091] [F097] [F100] [F101] |

Rincian model Genetic Algorithm yang digunakan pada FR-020 sampai FR-025: [F098] [F111] [F112] [F113] [F114]
- Satu kromosom mewakili jadwal lengkap seluruh fakultas dalam satu run; satu kelas reguler (`perlu_dijadwalkan = Ya`) atau satu **Grup Tandem** (`tandem_group_id`) adalah satu gen berisi referensi kelas tetap, ruangan, dan **Slot Waktu**. [F098]
- Untuk kelas dengan lebih dari satu pertemuan per minggu, seluruh sesinya diwariskan sebagai satu kesatuan gen. [F098]
- Hard constraint H1–H11: kesesuaian kurikulum (H1), kesesuaian periode semester aktif (H2), kesatuan mata kuliah tandem (H3), tidak ada bentrok dosen termasuk lintas fakultas (H4), tidak ada bentrok ruangan (H5), kapasitas ruangan ≥ `estimasi_peserta` (H6), ketersediaan ruangan (H7), kesesuaian jenis ruangan (H8), durasi sesuai **Pola Sesi** (H9), validitas **Slot Waktu** (H10), dan batas total load dosen sesuai `Ket. Dosen` (H11, dicek pada input **Teaching Load** & **Validasi Pra-Jadwal**, tetap tercatat jika di-*override*). [F112]
- Soft constraint S1–S5 dengan bobot awal: preferensi waktu dosen (`0,20`), preferensi ruangan dosen (`0,25`), kepadatan jadwal dosen (`0,20`), distribusi jadwal dosen (`0,15`), dan distribusi mata kuliah (`0,20`). [F113]
- `S(s)` adalah penalti soft constraint terbobot yang dinormalisasi ke rentang `0–1`, dengan rumus normalisasi awal `S(s) = 0,20 * S1(s) + 0,25 * S2(s) + 0,20 * S3(s) + 0,15 * S4(s) + 0,20 * S5(s)` (penyebut `0` menghasilkan `Si(s) = 0`, dapat disesuaikan saat kalibrasi P1/uji data). [F111] [F133] [F141]
- Operator & parameter awal: populasi acak menghormati **Lock** (uji 15, 30, 60), Tournament Selection (`k = 2`), Uniform Crossover (`0,8`), Mutasi per gen (`0,05`, tidak mengenai **Lock**), Repair (maks 10 iterasi, tidak mengubah **Lock** & H11), Elitism + *best-so-far*, Terminasi (`Fitness = 1`, stagnasi 10 generasi, atau batas generasi awal 100). [F114]

## 5. Antarmuka Eksternal (pengguna, perangkat keras, perangkat lunak, komunikasi)

- **Antarmuka pengguna:** HTML5, Tailwind CSS v4 (build CLI statis ke `public/assets/css/app.css`), dan Vanilla JavaScript (ES2025, Fetch API). Bootstrap 5 dan jQuery 3.0.0 tidak digunakan. [F093] [F122] [F167]
- **Antarmuka perangkat keras:** Perangkat keras pengembangan (Acer Aspire A315-23, AMD Ryzen 3 3250U 2,60 GHz, RAM 8 GB, AMD Radeon Vega 3) dan server produksi VPS IDCloudHost (Ubuntu 24.04 LTS, 2 vCPU, 2 GB RAM, 20 GB Disk; rencana swap 1–2 GB). [F115] [F116]
- **Antarmuka perangkat lunak:** MySQL untuk penyimpanan data; PHP CLI worker untuk eksekusi GA latar belakang melalui tabel `ga_jobs`; PhpSpreadsheet untuk ekspor Excel berformat SIU; Dompdf untuk ekspor PDF; tanpa integrasi API/basis data langsung dengan SIU. [F094] [F095] [F100] [F101] [F125] [F127]
- **Antarmuka komunikasi:** HTTP/HTTPS melalui Apache (dengan domain dan SSL di produksi VPS), endpoint polling AJAX (Fetch API) antara browser dan server untuk memantau progres GA. [F096] [F123]

## 6. Kebutuhan Non-Fungsional (performa, keamanan, keandalan, lainnya)

- **Performa:** Evaluator constraint menggunakan indeks in-memory tanpa query database di dalam loop evolusi. [F099]
- **Performa (eksekusi panjang):** Eksekusi GA skala seluruh fakultas (D3) dijalankan melalui PHP CLI worker asinkron karena berisiko melampaui `max_execution_time` default PHP (30 detik) jika dijalankan dalam satu HTTP request. [F127]
- **Performa (target numerik awal):** Waktu respons HTTP biasa (tanpa eksekusi GA) `≤ 3 detik`; durasi eksekusi GA awal untuk 100 generasi pada VPS 2 vCPU/2 GB RAM: D1 `≤ 10 detik`, D2 `≤ 60 detik`, D3 `≤ 5 menit` per run (dapat disesuaikan setelah benchmark 90-run). [F142]
- **Keamanan:** Menggunakan PDO *prepared statements*, perlindungan CSRF token, escaping XSS, `password_hash`, *session hardening*, dan RBAC untuk 3 peran (**Admin**, **Pengelola Fakultas**, **Operator Akademik**). [F092]
- **Keamanan (dependensi UI):** Bootstrap 5 dan jQuery 3.0.0 dihapus dari rancangan untuk menghindari konflik framework CSS serta celah XSS pada jQuery < 3.5.0 (`CVE-2020-11022` dan `CVE-2020-11023`). [F122] [F168]
- **Keandalan:** Tersedia selama periode penyusunan jadwal dan pengujian (*best-effort* di VPS tunggal tanpa target SLA formal 24/7); backup database MySQL dilakukan harian secara otomatis (`mysqldump`) atau sebelum rilis/perubahan besar; pemulihan worker PHP CLI menandai job yang terhenti atau *timeout* sebagai `failed` beserta pesan error di tabel `ga_jobs` tanpa mengganggu data **Teaching Load** maupun jadwal yang sudah dipublikasikan. [F143]
- **Lainnya (pengujian awal):** Belum ada test suite otomatis di repositori; pengujian awal direncanakan dimulai dari skrip CLI *smoke test* GA pada fase P4. [F136]

## 7. Kebutuhan Data

- **Database MySQL** menyimpan: [F094]
  - Data master: fakultas, prodi, semester, kurikulum, mata kuliah, dosen (beserta `Ket. Dosen`, `max_load_override`, `catatan_load`, placeholder), **Preferensi Dosen**, ruangan, jenis ruangan, blokir ketersediaan ruangan, dan **Slot Waktu**. [F094]
  - **Teaching Load**: `tandem_group_id`, `perlu_dijadwalkan`, `estimasi_peserta`, `kebutuhan_jenis_ruangan`, dan **Pola Sesi**. [F094]
  - Konfigurasi constraint & parameter GA. [F094]
  - Tabel `ga_jobs`: status, seed, parameter, generasi saat ini, fitness terbaik, jumlah pelanggaran hard constraint, pesan error, dan hasil. [F095] [F128]
  - Jadwal hasil GA: termasuk `is_locked` dan status Draft/Publik. [F094]
- **Data referensi FILKOM:** 225 baris, prodi `IF` 89, `SI` 89, `DKV` 47; 33 dosen termasuk lintas fakultas FEB & FATEK. [F102]
- **Contoh seeder ruangan sementara:** Sheet `RUANGAN` lama di `FILKOM_Teaching_Load.xlsx` dipakai sementara pada P1–P5 dengan penamaan diselaraskan ke label `Charge Lab` (`No`, `General Comp.`, `Keyboarding`, `DKV Comp.`, `BYOD Computer Lab`). [F105]
- **Kelas non-reguler pada data FILKOM:** `Skripsi = Yes` (seperti `Research Project I/II` dengan Load `1,5`) serta 12 baris MBKM/Magang/Independent Study (`SKS = 8` atau `4`) otomatis bertanda `perlu_dijadwalkan = Tidak`. [F104]

## 8. Batasan Desain dan Keputusan Arsitektur

- **Arsitektur Modular Monolith berbasis custom PHP MVC tanpa framework eksternal (ADR-0004):** Pemisahan modul di `app/Modules/`, lapisan inti di `app/Core/`, mesin optimasi terisolasi di `app/GA/`, adaptor ekspor di `app/Modules/Export/`, *constructor dependency injection*, isolasi superglobal pada `Request`/`Session`, dan SQL hanya di dalam `Repository` dengan PDO *prepared statements*. [F092] [F165] [F166]
- **Stack antarmuka Tailwind CSS v4 CLI dan Vanilla JavaScript (ADR-0005):** HTML5, Tailwind CSS v4 (build CLI statis ke `public/assets/css/app.css`), dan Vanilla JavaScript (ES2025, Fetch API); Bootstrap 5 dan jQuery 3.0.0 dihapus sepenuhnya untuk menghindari konflik CSS dan kerentanan XSS pada jQuery < 3.5.0 (`CVE-2020-11022` dan `CVE-2020-11023`). [F093] [F122] [F167] [F168]
- **ADR-0001 (Excel bridge alih-alih integrasi SIU atau impor Excel):** Pengisian **Teaching Load** dilakukan secara interaktif langsung di web dan ekspor Excel berformat SIU (mengisi kolom `Room`, `Day`, `Start`, `End` sesuai struktur **Teaching Load**) digunakan sebagai jembatan semi-otomatis, tanpa fitur impor Excel dan tanpa integrasi API/basis data langsung ke SIU. [F124] [F125] [F126]
- **ADR-0002 (Worker PHP CLI asinkron untuk eksekusi GA):** GA dijalankan secara asinkron menggunakan proses PHP CLI worker yang membaca/menulis status job pada tabel `ga_jobs` di MySQL sementara browser memantau progres melalui polling AJAX. Hosting VPS harus mengizinkan eksekusi proses PHP CLI. [F127] [F128] [F129]
- **ADR-0003 (Validasi Pra-Jadwal dan simpan Draft `Not Feasible`):** **Validasi Pra-Jadwal** (*pre-flight check*) dijalankan untuk mendeteksi ketidaklayakan data sejak awal, dan hasil terbaik (*best-so-far*) berstatus **Not Feasible** tetap disimpan sebagai **Draft Jadwal** beserta daftar konflik per hard constraint, sementara publikasi dan ekspor resmi hanya diizinkan pada `Feasible` atau `Feasible with Warnings` (`H(s) = 0`). [F130] [F131] [F132]

## Konflik Antar Sumber

Tidak ada konflik antar sumber yang tersisa (`KON-01` telah diselesaikan dengan menyelaraskan `SPEC.md` mengikuti tabel **Pola Sesi** pada `project_brief.md`). [F106] [F107]

## Pertanyaan Terbuka

Tidak ada pertanyaan terbuka yang tersisa (`TBD-01` sampai `TBD-13` telah dijawab pemilik proyek dan dicatat di `project_brief.md` serta `SPEC.md`; verifikasi teknis dukungan PHP CLI worker dilakukan saat setup VPS IDCloudHost). [F115] [F117] [F118] [F119] [F133] [F137] [F138] [F139] [F140] [F141] [F142] [F143] [F144] [F145] [F146] [F147] [F148] [F149] [F150] [F151] [F152] [F153] [F154]
