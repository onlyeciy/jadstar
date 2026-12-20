# Menambahkan validasi pra-jadwal dan menyimpan hasil `Not Feasible` sebagai Draft

Genetic Algorithm bersifat stokastik dan tidak dapat menjamin pemenuhan 100% hard constraint pada semua dataset. Kami memutuskan menambahkan **validasi pra-jadwal (*pre-flight check*)** untuk mendeteksi ketidaklayakan data sejak awal, serta tetap menyimpan hasil terbaik (*best-so-far*) berstatus `Not Feasible` sebagai **Draft** yang dapat diperbaiki manual oleh **Operator Akademik** — sambil tetap memblokir publikasinya sampai `H(s) = 0`.

## Considered Options

- **Membuang atau menolak menyimpan hasil `Not Feasible` (rancangan awal)**: ditolak karena membuang hasil komputasi dan memaksa pengulangan penuh walau hanya tersisa 1–2 konflik.
- **Melabeli pelanggaran hard constraint sebagai `Feasible with Warnings`**: ditolak karena jadwal dengan bentrok dosen atau ruangan tidak layak digunakan dan berbahaya bila terpublikasi.

## Consequences

- Publikasi dan ekspor jadwal resmi hanya diizinkan pada status `Feasible` atau `Feasible with Warnings` (`H(s) = 0`).
- Status `Not Feasible` wajib menampilkan daftar konflik per hard constraint agar mudah ditindaklanjuti melalui edit manual tervalidasi atau **Penguncian Kelas (Lock)** + jalankan ulang.
