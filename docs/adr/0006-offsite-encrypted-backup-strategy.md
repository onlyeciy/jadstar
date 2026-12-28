# Menggunakan backup database terpisah terenkripsi (`age`) ke Google Drive via `rclone`

## Status
Accepted

## Context
JADSTAR di-deploy pada satu VPS IDCloudHost (Ubuntu 24.04 LTS, 2 vCPU, 2 GB RAM, 20 GB Disk). Menyimpan file `mysqldump` hanya di dalam VPS menciptakan titik kegagalan tunggal (*single point of failure*): kegagalan disk, salah hapus VPS, ransomware, atau kehabisan ruang 20 GB dapat menghilangkan data produksi sekaligus seluruh backup. Di sisi lain, standar keamanan OWASP menekankan bahwa backup harus **terpisah** dari sistem produksi (lokasi/infrastruktur, hak akses/kredensial, di luar web root, dan terenkripsi) serta diuji pemulihannya (*restore drill*).

## Decision
Menerapkan strategi backup database MySQL JADSTAR mengikuti prinsip ringan **3-2-1**:
1. **Backup utama (otomatis harian):** skrip `scripts/backup_db.sh` dijalankan via `cron` di VPS untuk membuat `mysqldump --single-transaction | gzip -9`, mengenkripsinya secara asimetris dengan **`age`** menggunakan *public key*, mengunggah hasilnya ke **Google Drive** khusus backup melalui **`rclone`** (HTTPS/TLS), lalu menghapus file staging sementara di VPS setelah upload terverifikasi.
2. **Salinan kedua (berkala):** mengunduh arsip terenkripsi ke penyimpanan **lokal** tim secara mingguan dan sebelum milestone besar (migrasi DB, rilis, UAT, sidang).
3. **Pemisahan kunci:** VPS hanya menyimpan **`age` public key** (hanya dapat mengenkripsi backup baru), sedangkan **private key** disimpan di luar VPS (password manager tim) sehingga kompromi VPS tidak membuka isi backup lama.

## Considered Options
- **Backup hanya di dalam VPS yang sama**: ditolak karena tidak tahan kegagalan disk/VPS, mudah ikut terhapus saat peretasan, dan menguras ruang 20 GB.
- **Backup lokal manual saja**: ditolak sebagai backup utama karena rawan lupa, tidak otomatis harian, dan bergantung perangkat tunggal.
- **Enkripsi `gpg`**: ditolak untuk skrip otomatis karena pengelolaan *keyring* dan trust model lebih rumit dibanding `age` (meski bawaan Ubuntu).
- **Cloudflare R2 / Backblaze B2 (S3-compatible)**: opsi lebih kuat secara keamanan karena mendukung *write-only* / *object lock* (*immutable*) penuh, namun saat ini dipilih Google Drive via `rclone` karena lebih praktis dan familier untuk kebutuhan proyek skripsi tim 2 orang.

## Consequences
- **Positive**: Backup harian otomatis terpisah dari VPS IDCloudHost, arsip tetap aman bila akun cloud atau staging VPS bocor karena terenkripsi asimetris dengan `age`, disk 20 GB VPS tetap lega, dan tersedia salinan lokal berkala.
- **Negative**: Token OAuth Google Drive di VPS secara teknis masih memiliki izin akses terhadap folder/akun Google yang ditautkan (tidak seketat *object lock* S3/R2/B2), dan kehilangan *private key* `age` membuat seluruh backup tidak dapat dipulihkan.
- **Mitigation**: Gunakan **akun Google terpisah khusus backup**, simpan *private key* `age` di dua tempat aman di luar VPS (mis. password manager tim), terapkan salinan lokal berkala, dan lakukan uji pemulihan (*restore drill*) secara berkala. Jika di masa depan dibutuhkan *immutability* penuh, remote `rclone` dapat dipindahkan ke Cloudflare R2 atau Backblaze B2 tanpa mengubah alur skrip `backup_db.sh`.

## Trade-offs
Kemudahan operasional proyek skripsi dan pemisahan terenkripsi via Google Drive + `age` diprioritaskan di atas fitur *object lock / immutable storage* penuh pada layanan S3-compatible berbayar.
