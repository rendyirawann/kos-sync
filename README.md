# Kos Sync

Aplikasi milik pemilik kos (bukan SaaS) untuk **memasang iklan kamar yang masih kosong** di landing page,
menerima **pengajuan sewa**, mengonfirmasi via **WhatsApp & email**, menerima **konfirmasi pembayaran lewat form**,
dan **menagih sewa bulanan secara otomatis** — sehingga pemilik tidak perlu menagih penghuni satu per satu.

## Fitur utama

| Area | Fitur |
|---|---|
| Landing page publik | Pencarian kos (lokasi/nama/fasilitas), filter tipe & harga, chip fasilitas, favorit (disimpan di browser), detail kos dengan pilihan tipe & nomor kamar, SEO lengkap |
| Pengajuan sewa | Form tanpa akun, ringkasan biaya otomatis, kode pesanan, halaman status via *signed URL*, tombol "Konfirmasi via WhatsApp", cek pesanan dengan kode + nomor WA |
| Pembayaran | Form konfirmasi + unggah bukti (disimpan privat), verifikasi pemilik, kamar otomatis Dipesan → Terisi |
| Tagihan bulanan | Tagihan dibuat otomatis untuk penghuni aktif, pengingat H-3/H-1/H-0 + berkala saat terlambat (email, opsional WhatsApp via Fonnte), link bayar untuk penghuni, ringkasan harian ke pemilik |
| Panel "Kelola Kos" | Ringkasan KPI & grafik, kos & tipe kamar (fasilitas, foto, buat unit kamar massal), manajemen kamar, pemesanan, tagihan & pembayaran, fasilitas, pengaturan |
| Panel sistem (Metronic) | Pengguna, role & permission (Spatie), log aktivitas, pengaturan branding/SEO, sesi login |
| Keamanan | Security headers + CSP, rate limit, honeypot/time-trap, Turnstile opsional, otorisasi Policy/Gate, log keamanan — lihat [docs/SECURITY.md](docs/SECURITY.md) |

## Tech stack

- PHP 8.4, **Laravel 12**, PostgreSQL
- Blade + **Tailwind CSS 4** + **Alpine.js 3** + Lucide (halaman publik & panel Kelola Kos, via Vite 7)
- Tema Metronic (Bootstrap 5, jQuery, DataTables) untuk panel sistem lama
- Spatie Permission & Activitylog, Laravel Reverb (realtime panel admin), Socialite
- Tooling: Pest/PHPUnit, Laravel Pint, Larastan (level 5), ESLint, Prettier, Laravel Boost

## Kebutuhan sistem

PHP ≥ 8.2 dengan ekstensi `pdo_pgsql`, `gd`, `intl`, `zip`, `sodium` · Composer 2 · Node.js ≥ 20 · PostgreSQL ≥ 13.

## Instalasi

```bash
git clone <repo> kos-sync && cd kos-sync
composer install
npm install
cp .env.example .env            # lalu isi DB_*, MAIL_*, KOS_WHATSAPP, dst.
php artisan key:generate
php artisan migrate --seed       # role, Superadmin, master fasilitas (+ data contoh di APP_ENV=local)
php artisan storage:link         # wajib: foto kos disajikan dari /storage
npm run build
```

Password Superadmin diambil dari `SEED_SUPERADMIN_PASSWORD`; bila kosong dibuat acak dan ditampilkan sekali di terminal.

## Menjalankan (development)

```bash
php artisan serve --port=8881    # aplikasi
npm run dev                      # Vite + hot reload (opsional; tanpa ini pakai hasil npm run build)
php artisan queue:work           # kirim email notifikasi & pengingat (antrean database)
php artisan schedule:work        # penjadwal: billing:run 08.00 WIB, bookings:expire tiap 15 menit
php artisan reverb:start         # opsional: realtime panel admin
```

Halaman penting: `/` (landing), `/admin/login`, `/admin/kos` (Kelola Kos), `/admin/dashboard` (panel sistem).

> Data contoh (APP_ENV=local) memakai email `@example.test`. Jangan menjalankan `queue:work`
> dengan SMTP sungguhan sebelum data contoh dihapus.

## Konfigurasi penting `.env`

| Key | Fungsi |
|---|---|
| `KOS_WHATSAPP`, `KOS_NOTIFICATION_EMAIL` | Kontak pemilik untuk tombol WA & email notifikasi (bisa juga diatur dari Pengaturan Kos) |
| `KOS_PAYMENT_SCHEME` | `first_month` (bulan pertama + deposit, sisanya ditagih bulanan) atau `full` |
| `KOS_REMINDER_DAYS_BEFORE`, `KOS_OVERDUE_*` | Jadwal pengingat tagihan |
| `KOS_WA_GATEWAY=fonnte` + `FONNTE_TOKEN` | Kirim WhatsApp otomatis tanpa klik (opsional) |
| `SECURITY_*`, `RATE_LIMIT_*`, `TRUSTED_PROXIES` | Header keamanan, batas permintaan, proxy |
| `TURNSTILE_*` | Cloudflare Turnstile di form publik (opsional) |

Semua key dijelaskan di [.env.example](.env.example).

## Testing & kualitas kode

```bash
php artisan test                         # feature test (SQLite in-memory)
./vendor/bin/pint --test                 # format PSR-12 / preset laravel
./vendor/bin/phpstan analyse             # Larastan level 5
npm run lint && npm run format:check     # ESLint + Prettier
composer audit && npm audit --omit=dev   # celah dependensi
```

## Struktur folder

```
app/
  Enums/                 Status: Booking, Room, Invoice, Payment, PropertyGender, FacilityScope
  Http/Controllers/
    Frontend/            Landing, detail kos, pengajuan sewa, status pesanan, tagihan, SEO
    Backend/Kos/         Panel Kelola Kos
    Backend/*            Panel sistem (Metronic)
  Http/Requests/         FormRequest (Kos/, Public/, Auth/)
  Http/Middleware/       SecurityHeaders, BlockSuspiciousRequests, ProtectAgainstSpam, SanitizeInput
  Models/                Property, RoomType, Room, Facility, Image, Booking, Payment, Invoice, User, Setting
  Notifications/         Email pemesanan, pengingat tagihan, ringkasan pemilik
  Policies/              Otorisasi data kos & pemesanan
  Services/              BookingService, BillingService, PropertyService, RoomTypeService, ImageService, WhatsAppGateway
  Support/               Brand, KosSettings, WhatsApp, Money, ErrorMessage, ActivityRecorder
config/kos.php, config/seo.php, config/security.php
resources/views/
  frontend/              Halaman publik (Tailwind)        owner/      Panel Kelola Kos (Tailwind)
  backend/               Panel sistem (Metronic)          errors/     Halaman error mandiri
  partials/seo.blade.php Meta SEO bersama                 components/ Blade components
tests/Feature/           BookingFlow, Billing, OwnerPanel, SecurityAndSeo
docs/                    Dokumentasi teknis
```

## Dokumentasi

- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) — alur request, layer, modul
- [docs/DATABASE.md](docs/DATABASE.md) — tabel, relasi, ERD
- [docs/SECURITY.md](docs/SECURITY.md) — kontrol keamanan (OWASP) & pelaporan celah
- [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) — panduan deploy ke VPS langkah demi langkah (Nginx, PHP-FPM, PostgreSQL, HTTPS, queue, backup)
- [docs/CHANGELOG.md](docs/CHANGELOG.md) — riwayat perubahan

`routes/api.php` belum berisi endpoint, sehingga belum ada `docs/API.md`.

## AI tooling (Claude Code)

- [CLAUDE.md](CLAUDE.md) — konteks & aturan project untuk Claude Code.
- Laravel Boost (MCP `laravel-boost` di `.mcp.json`) — dokumentasi sesuai versi, query DB, log.
- Skill project di `.ai/skills/` (disinkron ke `.claude/skills/` dengan `php artisan boost:update`):
  `laravel-feature`, `code-standards`, `security-review`, `validation-and-errors`, `ui-and-branding`,
  `seo-page`, `testing`, `deployment`, `project-setup`.
