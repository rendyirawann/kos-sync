# Changelog

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/) dan [Semantic Versioning](https://semver.org/lang/id/).

## [Unreleased]

### Changed
- Halaman publik & panel Kelola Kos memakai layout full width (grid hingga 5 kolom di layar lebar).

### Added
- Foto ilustrasi berlisensi bebas dari Wikimedia Commons untuk data demo (`DemoPhotoSeeder`, kredit di `database/seeders/demo-photos/CREDITS.md`) dan atribusi foto di galeri.

## [0.1.0] - 2026-12-02

### Added
- Identitas **Kos Sync**: logo SVG (ikon, lengkap, terang), favicon set, `site.webmanifest`, OG image.
- Modul bisnis kos: kos, tipe kamar, unit kamar, fasilitas, galeri foto, pemesanan, konfirmasi pembayaran.
- Landing page publik bergaya KosKita: pencarian & filter, favorit, detail kos, form sewa, status pesanan (signed URL), cek pesanan.
- Panel **Kelola Kos**: ringkasan KPI & grafik, kos/tipe kamar/kamar, pemesanan, tagihan & pembayaran, fasilitas, pengaturan.
- **Penagihan otomatis**: tagihan bulanan, pengingat H-3/H-1/H-0 & saat terlambat (email, WhatsApp via Fonnte opsional), link bayar penghuni, ringkasan harian pemilik (`billing:run`).
- Konfirmasi via WhatsApp (wa.me) & email antrean untuk setiap perubahan status.
- SEO: `config/seo.php`, partial meta bersama, Open Graph/Twitter/JSON-LD, `robots.txt` & `sitemap.xml` dinamis.
- Halaman error mandiri untuk 14 kode status; respon JSON seragam `{status, message, errors?}`.
- Bahasa Indonesia (`lang/id`), log keamanan terpisah, honeypot/time-trap/Turnstile, rate limiter `booking`.
- Tooling: Larastan level 5, ESLint, Prettier, Laravel Boost, CLAUDE.md & skill project, dokumentasi `docs/`.
- Feature test: alur pemesanan, penagihan, panel pemilik, keamanan & SEO.

### Changed
- Security headers: CSP berdasarkan domain yang dipakai, tanpa CORP ketat, noindex di non-production.
- Kebijakan password: wajib huruf besar-kecil + angka.
- Laravel 12.50 → 12.75 dan pembaruan patch dependensi saat audit.

### Fixed
- Unggahan SVG (stored XSS) & ekstensi file dari klien.
- `public/storage` bukan symlink.
- Lupa password membocorkan email terdaftar.
- View konfirmasi password & verifikasi email yang hilang; TypeError event `Verified`.

### Security
- `composer audit` dan `npm audit` bersih.
