# Arsitektur Kos Sync

## Alur request

```mermaid
flowchart LR
    B[Browser] --> MW[Middleware global<br/>SecurityHeaders · BlockSuspiciousRequests]
    MW --> WEB[Grup web<br/>session · CSRF · SanitizeInput · throttle:web]
    WEB --> R[Route + middleware route<br/>auth · can:* · throttle · antispam · signed]
    R --> FR[FormRequest<br/>authorize + rules + pesan ID]
    FR --> C[Controller tipis]
    C --> S[Service<br/>BookingService · BillingService · ...]
    S --> M[(Model Eloquent / PostgreSQL)]
    S --> N[Notification → queue → email]
    C --> V[Blade view / redirect / JSON]
```

Prinsip layer:

| Layer | Tanggung jawab | Contoh |
|---|---|---|
| Controller | Terima request, panggil service, kembalikan response | `Backend/Kos/BookingController` |
| FormRequest | Validasi + otorisasi + nama atribut/pesan Bahasa Indonesia | `Requests/Public/StoreBookingRequest` |
| Policy / Gate | Siapa boleh apa | `Policies/BookingPolicy`, gate `owner.access` |
| Service | Logika bisnis, transaksi DB, lock baris | `Services/BookingService::confirm()` |
| Model | Relasi, cast enum, scope query | `Models/Room::scopeAvailable()` |
| Enum | Status & label | `Enums/BookingStatus` |
| Support | Helper tanpa state | `Support/WhatsApp`, `Support/Money` |

## Modul

### 1. Publik (landing & pemesanan) — `Http/Controllers/Frontend`
- `HomeController` — daftar kos terbit + statistik; filter/cari di sisi klien (Alpine `kosSearch`).
- `PropertyController@show` — detail kos `/kos/{slug}`.
- `BookingController` — form `/kos/{slug}/sewa` → `BookingService::submit()` (lock kamar, kode `KS-yymmdd-XXXXX`).
- `BookingTrackingController` — status pesanan `/pesanan/{code}` (**signed URL**), form konfirmasi bayar, cek pesanan.
- `InvoiceController` — halaman tagihan bulanan `/tagihan/{number}` (signed URL) + unggah bukti.
- `SeoController` — `robots.txt`, `sitemap.xml` (dicache, dibersihkan saat data kos berubah).

### 2. Panel Kelola Kos — `Http/Controllers/Backend/Kos`, view `resources/views/owner`
Ringkasan, Kos & Tipe Kamar, Kamar, Pemesanan, Tagihan & Pembayaran, Fasilitas, Pengaturan.
Akses: permission `kos.manage` (data master) dan `booking.manage` (pemesanan & tagihan); Superadmin lolos lewat `Gate::before`.

### 3. Panel sistem — `Http/Controllers/Backend/*`, view `resources/views/backend`
Template Metronic bawaan: pengguna, role/permission, log aktivitas, pengaturan branding & SEO.

## Siklus pemesanan

```mermaid
stateDiagram-v2
    [*] --> pending: penyewa mengajukan
    pending --> awaiting_payment: pemilik konfirmasi (kamar Dipesan)
    pending --> rejected: pemilik tolak / kamar diambil pengaju lain
    awaiting_payment --> payment_review: penyewa isi form bayar
    awaiting_payment --> expired: lewat batas bayar (bookings:expire)
    payment_review --> active: pemilik verifikasi (kamar Terisi)
    payment_review --> awaiting_payment: bukti ditolak
    active --> completed: check-out (kamar Tersedia)
    pending --> cancelled
    awaiting_payment --> cancelled
    active --> cancelled
```

## Penagihan bulanan

`billing:run` (setiap hari 08.00 WIB, `routes/console.php`):

1. `BillingService::generateDue()` — untuk setiap booking `active`, buat `invoices` untuk bulan yang belum
   tercakup pembayaran awal dan jatuh temponya ≤ hari ini + `invoice_lookahead_days` (idempoten, unik per periode).
2. `sendScheduledReminders()` — kirim `InvoiceReminder` (email) + WhatsApp via `WhatsAppGateway` (bila Fonnte aktif)
   pada H-x yang diatur, lalu tiap N hari saat terlambat, maksimal M kali; maksimal sekali per hari per tagihan.
3. `sendOwnerDigest()` — email ringkasan ke pemilik bila ada yang jatuh tempo/terlambat/menunggu verifikasi.

Penghuni membayar lewat link tagihan → `Payment` dengan `invoice_id` → pemilik verifikasi → tagihan `paid`.
Check-out/pembatalan membatalkan tagihan yang belum dibayar.

## Konfigurasi

- `config/kos.php` — default bisnis; nilai di tabel `settings` (prefix `kos_`, via `Support/KosSettings`) menimpanya.
- `config/seo.php` — meta default; `partials/seo.blade.php` dipakai semua layout.
- `config/security.php` — CSP, HSTS, rate limit, anti-spam.

## Penjadwal & antrean

| Command | Jadwal | Fungsi |
|---|---|---|
| `bookings:expire` | tiap 15 menit | Pesanan lewat batas bayar → kedaluwarsa, kamar dilepas |
| `billing:run` | 08.00 WIB | Tagihan, pengingat, ringkasan pemilik |

Semua notifikasi `ShouldQueue` + `afterCommit()` → perlu `php artisan queue:work`.
