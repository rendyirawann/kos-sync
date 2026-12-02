# Keamanan Kos Sync

Acuan: OWASP Top 10 (2021) & OWASP ASVS Level 2. Keamanan utama ada di sisi server (validasi, otorisasi,
CSRF); header browser dibuat lengkap tetapi tidak mematikan fitur tema.

## Melaporkan celah

Jangan membuka issue publik. Kirim detail (langkah reproduksi, dampak, versi) ke email pemilik aplikasi
yang tercantum di Pengaturan Kos atau ke pengelola repository secara privat. Kami menanggapi dalam 3 hari kerja.

## Kontrol per kategori

| OWASP | Kontrol | Lokasi |
|---|---|---|
| **A01 Broken Access Control** | Semua route admin di grup `auth`; data kos `can:kos.manage`, pemesanan/tagihan `can:booking.manage`, panel `can:owner.access`; Policy per model; FormRequest `authorize()`; scoped binding pembayaran ↔ pesanan; halaman penyewa hanya via **signed URL** berbatas waktu; kamar pada form sewa divalidasi milik kos yang sama (anti-IDOR) | `routes/web.php`, `app/Policies`, `app/Http/Requests` |
| **A02 Cryptographic Failures** | Password `hashed`; `SESSION_ENCRYPT=true`, cookie HttpOnly + SameSite=lax (+ Secure saat HTTPS); IP penyewa & path bukti bayar masuk `$hidden`; bukti bayar di disk privat | `app/Models`, `config/session.php` |
| **A03 Injection** | Semua query Eloquent/binding (`whereRaw`/`orderByRaw` memakai parameter); input `LIKE` di-escape; tidak ada `{!! !!}` untuk data pengguna; `SanitizeInput` membuang script/event handler; upload: `image`/`mimes` whitelist, nama acak, ekstensi dari isi file, SVG ditolak, `.htaccess` anti-eksekusi PHP di folder unggahan | `app/Models/Booking.php`, `app/Services/ImageService.php`, `storage/app/public/.htaccess` |
| **A04 Insecure Design** | Transaksi + `lockForUpdate` pada kamar (tidak ada double booking); konfirmasi untuk hapus/batal; aksi admin tercatat di activity log; link sensitif bertanda tangan & kedaluwarsa | `app/Services/BookingService.php` |
| **A05 Misconfiguration** | Security headers (CSP, XFO, nosniff, Referrer-Policy, Permissions-Policy, HSTS opsional); `X-Powered-By` dihapus; `Options -Indexes`, dotfile ditolak; noindex di non-production & area privat; halaman error tanpa detail exception; `env()` hanya di `config/` | `app/Http/Middleware/SecurityHeaders.php`, `public/.htaccess`, `bootstrap/app.php` |
| **A06 Vulnerable Components** | `composer audit` & `npm audit` bersih saat setup; lock file di-commit; override `ws` untuk rantai `laravel-echo` | `composer.lock`, `package.json` |
| **A07 Auth Failures** | Password min 8, huruf besar-kecil + angka (+ `uncompromised()` di production); `session()->regenerate()` saat login, invalidate + regenerate token saat logout; throttle login per email+IP dengan penguncian bertahap; pesan login & lupa password generik; token reset 60 menit | `app/Providers/AppServiceProvider.php`, `app/Http/Requests/Auth/LoginRequest.php` |
| **A08 Data Integrity** | Lock file; aset build Vite lokal (bukan CDN); CDN eksternal hanya Google Fonts & jsDelivr (latar animasi halaman login) | `vite.config.js` |
| **A09 Logging** | Channel `security` (daily, 30 hari): login berhasil/gagal (email disamarkan), lockout, logout, reset password, akses ditolak 403, spam form; activity log untuk perubahan data; tidak pernah mencatat password/token | `config/logging.php`, `bootstrap/app.php` |
| **A10 SSRF** | Tidak ada fitur fetch URL dari input pengguna; panggilan keluar hanya ke endpoint tetap (Turnstile, Fonnte) | `app/Rules/Turnstile.php`, `app/Services/WhatsAppGateway.php` |

## Anti-spam & rate limit

- Form publik (pengajuan sewa, konfirmasi bayar, tagihan, cek pesanan) serta login/daftar/lupa/reset password:
  **honeypot** + **time-trap** (< 3 detik ditolak diam-diam) lewat middleware `antispam` + `<x-honeypot />`.
- Cloudflare Turnstile opsional (`TURNSTILE_ENABLED=true` + key).
- Limiter: `web` 300/menit, `write` 60/menit, `login` 5/menit per email+IP, `password` 5/menit, `booking` 6/menit & 60/hari per IP.
  Kunci per user ID bila login, per IP bila tamu. 429 mengirim `Retry-After`.
- `BlockSuspiciousRequests` hanya memeriksa URL/query string, tidak pernah body form.

## CSRF

Semua form POST/PUT/PATCH/DELETE memakai `@csrf`; layout memiliki `<meta name="csrf-token">`; jQuery AJAX
mengirim `X-CSRF-TOKEN` otomatis dan 419 memunculkan pesan "Sesi kedaluwarsa". Tidak ada pengecualian CSRF
(belum ada webhook).

## Temuan & perbaikan saat setup

| Temuan | Perbaikan |
|---|---|
| Avatar & logo menerima SVG (stored XSS) dan ekstensi dari nama file klien | Hanya JPG/PNG/WEBP; nama acak + ekstensi dari isi file |
| `public/storage` folder biasa (bukan symlink) → foto unggahan 404 | `storage:link`, `.htaccess` dipindah ke `storage/app/public` |
| Lupa password membocorkan email terdaftar | Pesan seragam |
| Seeder mencetak password Superadmin yang di-hardcode | Dari env, atau acak bila kosong |
| CSP `connect-src ws: wss: https:` terlalu lebar; `Cross-Origin-Resource-Policy` ketat | Origin Reverb spesifik; CORP dihapus |
| View `auth.confirm-password`/`auth.verify-email` hilang; `Verified` event TypeError | View dibuat; event hanya untuk `MustVerifyEmail` |
| Script ter-obfuscate `partials/_rt.blade.php` | Diaudit: modal kredit developer (Ctrl+Shift+Alt), tanpa akses jaringan/data — dibiarkan, tidak dipasang di halaman publik |

## Catatan terbuka

- Kolom `users.nik` belum di-cast `encrypted` (panjang kolom 16 tidak cukup untuk ciphertext) — perlu migration bila NIK mulai diisi.
- Client secret social login disimpan apa adanya di tabel `settings`; pertimbangkan cast terenkripsi.
- `.env` lokal berisi kredensial SMTP Gmail sungguhan — rotasi sandi aplikasi bila file pernah dibagikan.
