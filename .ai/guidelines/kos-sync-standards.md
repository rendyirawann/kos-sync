# Kos Sync — standar project

## Arsitektur
- Controller tipis → FormRequest (rules + authorize + attributes/messages Bahasa Indonesia) → Service (`app/Services`, operasi multi-tabel di `DB::transaction()`) → Model.
- Otorisasi di `app/Policies` (permission `kos.manage`, `booking.manage`, gate `owner.access`); Superadmin lolos via `Gate::before`.
- Status memakai PHP Enum di `app/Enums` (label/warna di enum), bukan string ajaib.
- Konfigurasi bisnis lewat `App\Support\KosSettings::get()` (settings → `config/kos.php`); jangan memanggil `env()` di luar `config/`.
- Notifikasi email selalu `ShouldQueue` + `afterCommit()`.
- Eager load relasi (non-production memakai `preventLazyLoading`); query berulang jadi local scope.

## Keamanan (OWASP)
- Route admin di grup `auth` + `can:*`, aksi tulis `throttle:write`; form publik `throttle:booking` + `antispam` + `<x-honeypot />`.
- Halaman penyewa hanya lewat signed URL (`Booking::trackingUrl()`, `Invoice::payUrl()`).
- Tidak ada `{!! !!}` untuk data pengguna; raw SQL wajib binding; filter/sort di-whitelist (Rule::enum / Rule::in).
- Upload: `image|mimes:jpg,jpeg,png,webp|max`, nama acak, `guessExtension()`, tolak SVG/PHP/HTML; bukti bayar di disk privat.
- `$fillable` eksplisit, data sensitif di `$hidden`; jangan mencatat password/token ke log.
- CSP diatur hanya di `App\Http\Middleware\SecurityHeaders`.

## Gaya kode
- PSR-12 via Pint (preset laravel); Larastan level 5 tanpa error; ESLint + Prettier untuk `resources/js`.
- Type hint parameter & return di semua method; constructor property promotion; `match`; early return.
- Penamaan: Model singular PascalCase, tabel plural snake_case, route URL kebab-case, nama route bertitik (`invoices.index`), boolean `is_`/`has_`.
- PHPDoc Bahasa Indonesia di class & method publik: tujuan, `@param` (array shape), `@return`, `@throws`; komentar menjelaskan MENGAPA.

## UI
- Halaman publik & panel Kelola Kos: Tailwind 4 + Alpine + ikon Lucide (`<i data-lucide="...">`, daftarkan ikon baru di `resources/js/frontend.js`).
- Komponen: `x-owner.badge`, `x-owner.field`, `x-owner.gallery`, `x-frontend.property-card`, `x-frontend.photo`, `x-facility-icon`, `x-honeypot`.
- Panel sistem lama (Metronic) jangan dicampur dengan Tailwind.
