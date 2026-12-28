# Menggunakan arsitektur Modular Monolith dengan custom PHP MVC tanpa framework eksternal

## Status
Accepted

## Context
JADSTAR adalah aplikasi web penjadwalan mata kuliah Universitas Klabat yang dikembangkan tim kecil (2 orang) dengan tenggat 4 bulan untuk deployment pada VPS tunggal (2 vCPU, 2 GB RAM). Dokumen `docs/standarts/PHP_STANDART.md` menetapkan standar custom PHP MVC tanpa framework eksternal (`public/index.php -> Router -> Middleware -> Controller -> Service -> Repository -> View`, PSR-4 `App\` => `app/`, PDO *prepared statements*), sementara dokumen proposal awal sempat menyebut frasa ambigu *"MVC framework"*.

## Decision
Membangun JADSTAR sebagai **Modular Monolith** menggunakan **custom PHP MVC** (tanpa framework pihak ketiga), dengan pemisahan modul domain di bawah `app/Modules/` serta lapisan inti bersama (`app/Core/`), mesin optimasi terisolasi (`app/GA/`), dan adaptor ekspor (`app/Modules/Export/`). Seluruh ketergantungan diteruskan lewat constructor (*constructor dependency injection*), superglobal diisolasi pada kelas `Request`/`Session`, dan SQL hanya ditulis di dalam `Repository`.

## Considered Options
- **Laravel**: menyediakan ekosistem lengkap, tetapi menambah beban belajar, overhead memori/bootstrapping pada VPS 2 GB RAM, dependensi besar, serta bertentangan dengan `docs/standarts/PHP_STANDART.md`.
- **CodeIgniter 4**: lebih ringan dari Laravel, tetapi tetap menyimpang dari standar no-framework proyek dan mengurangi kendali penuh atas eksekusi worker CLI GA serta mekanisme routing ringan.
- **Microservices**: terlalu kompleks untuk tim 2 orang, volume pengguna rendah, dan kebutuhan deployment tunggal (XAMPP lokal & satu VPS produksi).

## Consequences
- **Positive**: Jejak memori kecil dan cocok untuk VPS 2 GB RAM, tidak ada lock-in framework, seluruh alur keamanan (CSRF, escaping, session hardening, per-record RBAC) transparan dan diaudit langsung, serta selaras 100% dengan `docs/standarts/PHP_STANDART.md`.
- **Negative**: Tim harus membangun dan menguji komponen fondasi sendiri (`Router`, `Request`, `Response`, `Session`, `Csrf`, `View`, `Database`, `ErrorHandler`).
- **Mitigation**: Komponen fondasi di `app/Core/` dijaga tetap kecil, ketat (PHPStan level 10, `strict_types=1`), dan dicakup pengujian unit.

## Trade-offs
Kesederhanaan operasional, keselarasan standar coding proyek, dan transparansi implementasi diprioritaskan di atas ketersediaan fitur *out-of-the-box* dari framework pihak ketiga.
