# Menggunakan Tailwind CSS v4 CLI dan Vanilla JavaScript alih-alih Bootstrap 5 dan jQuery 3.0.0

## Status
Accepted

## Context
Draf awal proposal mencantumkan Bootstrap 5 dan jQuery 3.0.0 sebagai stack antarmuka. Selain menimbulkan potensi konflik kelas CSS jika dipadukan dengan utilitas desain modern, jQuery versi di bawah 3.5.0 memiliki kerentanan XSS yang terdokumentasi (`CVE-2020-11022` dan `CVE-2020-11023`). Di sisi lain, interaktivitas UI JADSTAR cukup terbatas pada form dinamis, perhitungan `Total Load`, polling progres GA, filter jadwal, dan editor jadwal manual dengan Fetch API.

## Decision
Menggunakan HTML5, **Tailwind CSS v4** (build CLI statis ke `public/assets/css/app.css`), dan **Vanilla JavaScript (ES2025, Fetch API)** sebagai stack frontend standar, serta menghapus Bootstrap 5 dan jQuery 3.0.0 sepenuhnya.

## Considered Options
- **Bootstrap 5 + jQuery 3.0.0 (rancangan awal)**: ditolak karena konflik CSS dan risiko keamanan XSS pada jQuery lawas.
- **SPA framework (React/Vue)**: ditolak karena menambah kompleksitas build, routing ganda dengan PHP MVC, dan tidak dibutuhkan oleh cakupan halaman server-rendered JADSTAR.

## Consequences
- **Positive**: Bundle CSS statis kecil dan teroptimasi, zero runtime JS library vulnerability dari jQuery, dan integrasi langsung dengan view server-rendered PHP MVC.
- **Negative**: Komponen UI seperti modal, toast, dan validasi form interaktif harus dibangun sendiri sebagai partial PHP + modul JS kecil.
- **Mitigation**: Standarisasi komponen UI reusable di `app/Views/components/` dan modul JS terstruktur di `public/assets/js/` dengan helper escaping XSS terpusat.

## Trade-offs
Keamanan, ukuran aset ringan, dan kesederhanaan integrasi server-rendered diprioritaskan di atas ketersediaan widget siap pakai dari Bootstrap/jQuery maupun arsitektur SPA.
