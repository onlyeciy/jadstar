---
name: spec
description: Gunakan saat pengguna meminta spesifikasi (spec) disusun dari konteks percakapan dan pemahaman codebase, tanpa wawancara. Menghasilkan spec berisi problem statement, solusi, user stories, keputusan implementasi dan pengujian, serta human review.
---

# Membuat Spesifikasi

Ubah konteks percakapan saat ini dan pemahaman terhadap codebase menjadi sebuah spesifikasi (spec).

## Aturan Utama

- JANGAN melakukan wawancara atau menggali kebutuhan lewat pertanyaan. Sintesis informasi yang sudah diketahui.
- Satu-satunya pengecualian: konfirmasi titik pengujian (Langkah 2).
- JANGAN mengarang kebutuhan. Jika suatu cerita pengguna atau keputusan tidak berasal dari percakapan atau codebase, tandai dengan **[Asumsi]** dan cantumkan di Human Review.

## Proses

### 1. Eksplorasi repositori

Jika belum pernah dilakukan, eksplorasi repositori untuk memahami kondisi terkini codebase. Gunakan kosakata domain glossary proyek secara konsisten di seluruh spesifikasi, dan patuhi ADR (Architecture Decision Records) yang relevan dengan bagian sistem yang dikerjakan.

Jika repositori, glossary, atau ADR tidak tersedia, lanjutkan dengan konteks percakapan dan nyatakan ketiadaannya di Further Notes.

### 2. Tentukan titik pengujian (testing seams)

- Utamakan titik pengujian yang sudah tersedia dibandingkan membuat yang baru.
- Gunakan titik pengujian pada level tertinggi yang memungkinkan.
- Jika perlu titik pengujian baru, usulkan pada level tertinggi yang memungkinkan.
- Minimalkan jumlah titik pengujian di seluruh codebase. Idealnya cukup satu.

Sampaikan titik pengujian yang dipilih dan konfirmasikan kepada pengguna apakah sesuai ekspektasi mereka. Tunggu jawaban sebelum menulis spesifikasi. Jika pengguna tidak dapat dihubungi, lanjutkan dan tandai pilihan tersebut sebagai **[Asumsi]**.

### 3. Tulis spesifikasi

Gunakan template di bawah ini.

---

## Template Spesifikasi

### Problem Statement (Pernyataan Masalah)

Jelaskan masalah yang dihadapi pengguna dari sudut pandang pengguna.

### Solution (Solusi)

Jelaskan solusi yang ditawarkan dari sudut pandang pengguna.

### User Stories (Cerita Pengguna)

Buat daftar cerita pengguna yang panjang, bernomor, dan sangat lengkap, mencakup seluruh aspek fitur. Kelengkapan tidak boleh dicapai dengan mengulang cerita atau mengarang kebutuhan.

Format setiap cerita:

1. Sebagai seorang <aktor>, saya ingin <fitur>, sehingga <manfaat>.

Contoh:

1. Sebagai nasabah bank yang menggunakan aplikasi mobile banking, saya ingin melihat saldo rekening saya, sehingga saya dapat membuat keputusan yang lebih tepat mengenai pengeluaran saya.

### Implementation Decisions (Keputusan Implementasi)

Buat daftar keputusan implementasi yang telah ditetapkan. Dapat mencakup:

- Modul yang akan dibuat atau dimodifikasi.
- Interface modul yang akan diubah.
- Klarifikasi teknis dari developer.
- Keputusan arsitektur sistem.
- Perubahan skema database.
- Kontrak API.
- Detail interaksi antarkomponen atau antara pengguna dan sistem.

JANGAN mencantumkan path file spesifik atau potongan kode, karena cepat usang.

Pengecualian: jika prototipe menghasilkan potongan kode yang menggambarkan suatu keputusan lebih presisi daripada penjelasan tertulis (misalnya state machine, reducer, type shape, atau skema data), potongan itu boleh disertakan pada keputusan yang relevan. Sebutkan bahwa potongan berasal dari prototipe, dan batasi pada bagian yang menggambarkan keputusan penting.

### Testing Decisions (Keputusan Pengujian)

Sertakan:

- **Karakteristik pengujian yang baik:** hanya memeriksa perilaku eksternal sistem, bukan detail implementasi internal.
- **Titik pengujian:** yang dipilih pada Langkah 2 beserta status konfirmasinya.
- **Modul yang akan diuji.**
- **Prior art:** contoh atau pola pengujian serupa yang sudah ada di codebase. Jika tidak ada, nyatakan tidak ada.

### Out of Scope (Di Luar Cakupan)

Jelaskan hal yang secara eksplisit tidak termasuk dalam cakupan spesifikasi ini.

### Further Notes (Catatan Tambahan)

Cantumkan informasi relevan lainnya.

### Human Review (Tinjauan Manusia)

Bagian ini diisi oleh peninjau manusia. Agen hanya mengisi daftar asumsi dan pertanyaan terbuka. Agen TIDAK BOLEH mencentang checklist atau menetapkan status persetujuan.

**Asumsi yang perlu diverifikasi**

| No. | Asumsi | Dampak jika salah | Keputusan peninjau |
|-----|--------|-------------------|--------------------|
|     |        |                   |                    |

**Pertanyaan terbuka**

- (diisi agen; tulis "Tidak ada" jika kosong)

**Checklist peninjau**

- [ ] Problem statement sesuai dengan masalah pengguna yang sebenarnya.
- [ ] Solusi menjawab problem statement.
- [ ] User stories lengkap, tidak tumpang tindih, dan tidak mengandung kebutuhan karangan.
- [ ] Keputusan implementasi konsisten dengan glossary dan ADR.
- [ ] Titik pengujian disetujui.
- [ ] Pengujian memeriksa perilaku eksternal.
- [ ] Batasan out of scope disetujui.
- [ ] Semua asumsi sudah diverifikasi atau ditolak.

**Hasil tinjauan**

- Status: Menunggu tinjauan / Disetujui / Perlu revisi / Ditolak
- Peninjau:
- Tanggal:
- Catatan revisi: