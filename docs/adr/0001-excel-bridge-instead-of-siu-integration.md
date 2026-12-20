# Menggunakan ekspor Excel berformat SIU alih-alih integrasi langsung atau impor Excel

Integrasi API atau basis data langsung ke Sistem Informasi Unklab (SIU) berada di luar ruang lingkup skripsi, padahal narasumber menyebut input manual ke SIU sebagai beban terbesar (1–2 minggu). Kami memutuskan membangun **pengisian Teaching Load secara interaktif langsung di web** dan menyediakan **ekspor Excel berformat SIU** (mengisi kolom `Room`, `Day`, `Start`, `End` sesuai struktur Teaching Load) sebagai jembatan semi-otomatis — **tanpa fitur impor Excel** — sekaligus merevisi klaim penghematan waktu agar hanya mencakup tahap penyusunan jadwal.

## Considered Options

- **Integrasi langsung ke SIU**: ditolak karena tidak ada akses API/basis data SIU dan berada di luar kendali tim penelitian.
- **Impor Excel Teaching Load + ekspor Excel**: awalnya dipertimbangkan karena permintaan narasumber, lalu **ditolak** setelah memeriksa file asli `FILKOM_Teaching_Load.xlsx` (data tidak seragam, formula rapuh, tandem hanya ditandai urutan baris, tidak ada kolom `estimasi_peserta` dan `Pola Sesi`). Pengisian interaktif di web jauh lebih sederhana dibangun dan langsung mencegah data kotor sejak awal.
- **Tanpa format khusus SIU (rancangan awal)**: ditolak karena meninggalkan celah antara klaim manfaat dan cakupan nyata sistem.

## Consequences

- **Pengelola Fakultas** menyusun seluruh **Teaching Load** langsung di antarmuka web berbasis data master kurikulum dan dosen.
- Kompleksitas implementasi berkurang signifikan (tidak perlu parser Excel, deteksi tandem berbasis urutan baris, atau layar pratinjau error impor).
- Format ekspor Excel tetap harus mengikuti struktur kolom Teaching Load / SIU yang digunakan **Operator Akademik**.
- Klaim manfaat tidak boleh menjanjikan penghapusan penuh waktu input manual ke SIU.
