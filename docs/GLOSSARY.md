# JADSTAR

Sistem web penjadwalan mata kuliah otomatis berbasis Genetic Algorithm untuk menggantikan penyusunan jadwal manual di Microsoft Excel di Universitas Klabat.

## Language

### Peran

**Admin**:
Pengguna yang memelihara sistem dan mengelola akun pengguna untuk seluruh peran.

**Operator Akademik**:
Staf Kantor Wakil Rektor I (Sekretaris Wakil Rektor I) yang mengelola data master, memverifikasi kelengkapan **Teaching Load**, mengatur constraint, menjalankan **Validasi Pra-Jadwal** dan Genetic Algorithm, melakukan penyesuaian akhir, serta mempublikasikan dan mengekspor jadwal.
_Avoid_: Akademik, User Akademik

**Pengelola Fakultas**:
Peran gabungan untuk Kaprodi dan Dekan yang menyusun dan mengajukan **Teaching Load** fakultasnya secara interaktif di web.
_Avoid_: Kaprodi dan Dekan (kecuali saat menjelaskan struktur organisasi nyata di luar sistem)

### Domain Penjadwalan

**Teaching Load**:
Daftar penawaran kelas mata kuliah untuk satu semester dari satu fakultas beserta dosen pengampu, jumlah SKS, kelas paralel, estimasi peserta (dari pre-registration akhir semester sebelumnya atau input manual untuk kelas baru/susulan), kebutuhan jenis ruangan, **Pola Sesi**, status `perlu_dijadwalkan`, dan beban mengajar dosen. Melalui siklus **Draft Teaching Load** → **Diajukan** → **Terverifikasi**.

**Batas Beban Mengajar**:
Batas maksimum total beban SKS seorang dosen dalam satu semester yang mengikuti nilai default kategori `Ket. Dosen` (`Indeks`, `Tetap non-indeks`, atau `Staf`), atau nilai khusus yang ditetapkan **Operator Akademik** bagi dosen dengan jabatan struktural maupun tugas tertentu.
_Avoid_: max_load (pada narasi domain non-teknis)

**Grup Tandem**:
Sekelompok baris **Teaching Load** (umumnya lintas 2–4 prodi) yang diajarkan bersama oleh dosen yang sama pada ruang dan **Slot Waktu** yang sama, meskipun kode atau nama mata kuliahnya berbeda.

**Pola Sesi**:
Kombinasi jumlah pertemuan per minggu dan durasi per pertemuan yang dipilih untuk satu kelas pada **Teaching Load** sesuai buku panduan akademik (misalnya 3 SKS dapat berupa 1×2 jam atau 2×1,5 jam).

**Slot Waktu**:
Blok waktu resmi yang didefinisikan pada data master untuk satu sesi perkuliahan, mencakup jeda persiapan dan absensi 10 menit di awal jam kelas (misalnya blok 1,5 jam / 90 menit: `07.00–07.10` persiapan dan absensi, lalu `07.10–08.30` sesi pembelajaran).

**Preferensi Dosen**:
Catatan opsional waktu dan ruangan yang diharapkan seorang dosen untuk perhitungan penalti soft constraint; jika kosong tidak menimbulkan penalti.

**Penguncian Kelas (Lock)**:
Tanda pada satu kelas yang sudah dijadwalkan agar alokasi ruang dan waktunya tidak diubah saat Genetic Algorithm dijalankan ulang.

**Validasi Pra-Jadwal**:
Pemeriksaan deterministik terhadap kelengkapan dan kelayakan kasar data **Teaching Load**, ruangan, **Slot Waktu**, serta beban dosen sebelum Genetic Algorithm dijalankan.
_Avoid_: Pre-validation

**SIU (Sistem Informasi Unklab)**:
Sistem informasi akademik resmi Universitas Klabat di luar ruang lingkup integrasi langsung JADSTAR, tempat jadwal akhir dimasukkan oleh **Operator Akademik**.
_Avoid_: Sistem kampus (terlalu umum)

**Ekspor Excel Berformat SIU**:
Berkas keluaran jadwal tervalidasi (`H(s) = 0`) yang mengikuti struktur kolom **Teaching Load** dengan pengisian `Room`, `Day`, `Start`, dan `End` sebagai jembatan semi-otomatis ke **SIU (Sistem Informasi Unklab)**.
_Avoid_: Integrasi SIU, sinkronisasi SIU

**Pre-registration**:
Data prakiraan jumlah pendaftar mata kuliah dari akhir semester sebelumnya yang menjadi dasar pengisian estimasi peserta pada **Teaching Load**.
_Avoid_: KRS awal

**Total Load**:
Jumlah keseluruhan beban SKS mengajar seorang dosen dalam satu semester pada **Teaching Load**, mencakup kelas reguler maupun **Kelas Non-Reguler**.
_Avoid_: Ttl. Load (pada narasi formal), beban total

**Kelas Non-Reguler**:
Penawaran mata kuliah yang tidak memerlukan alokasi ruang dan **Slot Waktu** kelas reguler (seperti Skripsi, MBKM, Magang, dan Independent Study), sehingga tetap dihitung dalam **Total Load** dosen tetapi dikecualikan dari penjadwalan otomatis.
_Avoid_: Kelas tanpa ruang, kelas bebas jadwal

**Dosen Placeholder**:
Entri dosen sementara pada baris **Teaching Load** ketika pengampu definitif belum ditetapkan, sehingga penyusunan tetap dapat berlanjut dan dapat diganti tanpa menghapus data kelas.
_Avoid_: Dosen dummy, TBA lecturer

**Override Beban Mengajar**:
Keputusan pengecualian oleh **Operator Akademik** pada tahap **Validasi Pra-Jadwal** untuk tetap menjalankan penjadwalan meskipun seorang dosen melampaui **Batas Beban Mengajar** efektifnya, dengan pencatatan alasan sebagai jejak audit.
_Avoid_: Bypass H11, abaikan beban

**Ambang Peringatan**:
Batas maksimum penalti soft constraint yang memisahkan status jadwal **Feasible** dan **Feasible with Warnings** ketika seluruh hard constraint sudah terpenuhi.
_Avoid_: Warning threshold

### Status Teaching Load

**Draft Teaching Load**:
Status awal **Teaching Load** yang masih disusun oleh **Pengelola Fakultas** sebelum diajukan untuk diverifikasi **Operator Akademik**.

**Diajukan**:
Status **Teaching Load** yang telah dikirim oleh **Pengelola Fakultas** untuk diperiksa kelengkapannya oleh **Operator Akademik** dan terkunci dari pengubahan bebas.

**Terverifikasi**:
Status **Teaching Load** yang telah diperiksa dan disetujui kelengkapannya oleh **Operator Akademik**, sehingga layak masuk ke **Validasi Pra-Jadwal** dan penjadwalan otomatis.

### Status Jadwal

**Feasible**:
Status jadwal yang memenuhi seluruh hard constraint (`H(s) = 0`) dengan penalti soft constraint di bawah atau sama dengan **Ambang Peringatan** (`S(s) ≤ ambang_warning`); layak langsung dipublikasikan.

**Feasible with Warnings**:
Status jadwal yang memenuhi seluruh hard constraint (`H(s) = 0`) tetapi memiliki penalti soft constraint di atas **Ambang Peringatan** (`S(s) > ambang_warning`); tetap layak dipublikasikan setelah ditinjau **Operator Akademik**.

**Draft Jadwal**:
Status penyimpanan jadwal yang belum dipublikasikan (termasuk hasil **Not Feasible**) agar dapat diperbaiki manual atau dijadwalkan ulang sebelum memenuhi `H(s) = 0`.

**Not Feasible**:
Status jadwal yang masih melanggar satu atau lebih hard constraint (`H(s) > 0`); disimpan sebagai **Draft Jadwal** agar dapat diperbaiki manual atau dijadwalkan ulang dengan **Penguncian Kelas (Lock)**, dan tidak boleh dipublikasikan sebelum `H(s) = 0`.
