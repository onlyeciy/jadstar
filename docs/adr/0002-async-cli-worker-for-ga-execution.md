# Menjalankan Genetic Algorithm melalui worker PHP CLI latar belakang

Eksekusi Genetic Algorithm untuk skala seluruh fakultas (D3) berisiko melampaui `max_execution_time` default PHP (30 detik) jika dijalankan dalam satu HTTP request. Kami memutuskan menjalankan GA secara asinkron menggunakan proses **PHP CLI worker** yang membaca/menulis status job pada tabel MySQL, sementara browser memantau progres melalui endpoint polling AJAX.

## Considered Options

- **Satu HTTP request sinkron (dengan menaikkan timeout)**: ditolak karena rentan putus koneksi di browser/reverse proxy, memblokir worker web server, dan tidak menampilkan progres evolusi.
- **Queue broker eksternal (Redis/RabbitMQ)**: ditolak karena menambah beban infrastruktur di XAMPP lokal dan VPS tanpa kebutuhan throughput tinggi.

## Consequences

- Dibutuhkan tabel `ga_jobs` (status, seed, parameter, generasi saat ini, fitness terbaik, pesan error, hasil) dan skrip worker CLI.
- Hosting VPS harus mengizinkan eksekusi proses PHP CLI dari server.
