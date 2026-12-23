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

### Status Jadwal

**Feasible**:
Status jadwal yang memenuhi seluruh hard constraint (`H(s) = 0`) dengan penalti soft constraint di bawah atau sama dengan ambang peringatan (`S(s) ≤ ambang_warning`); layak langsung dipublikasikan.

**Feasible with Warnings**:
Status jadwal yang memenuhi seluruh hard constraint (`H(s) = 0`) tetapi memiliki penalti soft constraint di atas ambang peringatan (`S(s) > ambang_warning`); tetap layak dipublikasikan setelah ditinjau **Operator Akademik**.

**Draft Teaching Load**:
Status awal **Teaching Load** yang masih disusun oleh **Pengelola Fakultas** sebelum diajukan untuk diverifikasi **Operator Akademik**.

**Draft Jadwal**:
Status penyimpanan jadwal yang belum dipublikasikan (termasuk hasil **Not Feasible**) agar dapat diperbaiki manual atau dijadwalkan ulang sebelum memenuhi `H(s) = 0`.

**Not Feasible**:
Status jadwal yang masih melanggar satu atau lebih hard constraint (`H(s) > 0`); disimpan sebagai **Draft Jadwal** agar dapat diperbaiki manual atau dijadwalkan ulang dengan **Penguncian Kelas (Lock)**, dan tidak boleh dipublikasikan sebelum `H(s) = 0`.
