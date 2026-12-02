---
name: ui-and-branding
description: Gunakan saat membuat atau mengubah tampilan Kos Sync - layout publik/panel Kelola Kos, komponen Blade, warna brand teal, ikon Lucide, logo/favicon, aset Vite, atau saat aset/CDN baru diblokir CSP.
---

# UI & branding

## Dua dunia UI

| Area | Stack | Layout |
|---|---|---|
| Publik (`/`, `/kos/*`, `/pesanan/*`, `/tagihan/*`) | Tailwind 4 + Alpine + Lucide via Vite | `frontend.layout` |
| Panel Kelola Kos (`/admin/kos`, properties, rooms, bookings, invoices, …) | sama | `owner.layout` |
| Panel sistem (`/admin/dashboard`, users, roles, settings) | Metronic (Bootstrap/jQuery), tanpa Vite | `backend.layout.app` |

Jangan mencampur kelas Bootstrap ke view Tailwind atau sebaliknya.

## Brand

- Warna: teal `brand-50…950` (utama `brand-600 #0d9488`, `brand-700 #0f766e`), aksen amber. Token di `resources/css/app.css` (`@theme`).
- Komponen CSS: `.btn-primary`, `.btn-light`, `.btn-outline`, `.btn-danger`, `.btn-whatsapp(-solid)`, `.card`, `.form-label`, `.form-input`, `.form-error`, `.badge`, `.chip`.
- Logo: `public/logo.svg` (lengkap), `logo-icon.svg` (ikon), `logo-light.svg` (latar gelap); favicon set & `og-image.png`. Dipakai lewat `$brand['logo_url']`, `$brand['logo_light_url']` (cache busting `?v=filemtime`).
- Nama aplikasi: `config('app.name')` / `$brand['name']` — jangan hardcode.
- Regenerasi raster dari SVG: lihat skill `project-setup` (sharp + png-to-ico).

## Komponen Blade

`x-owner.badge :tone`, `x-owner.field name label`, `x-owner.gallery :images`, `x-frontend.property-card :property`,
`x-frontend.photo :src :seed` (fallback ilustrasi `x-frontend.building`), `x-facility-icon :name`, `x-honeypot`.

## Ikon

`<i data-lucide="receipt" class="size-4"></i>` — ikon baru WAJIB diimpor & didaftarkan di `resources/js/frontend.js` (objek `ICONS`), lalu `npm run build`. Untuk konten yang dirender Alpine belakangan, panggil `window.renderIcons()`.

## Alpine

Komponen terdaftar di `resources/js/frontend.js`: `kosSearch`, `bookingForm`, `gallery`, `moneyInput`, `copyText`; store `toast` & `favorites`. Flash `session('success'|'error')` otomatis jadi toast.

## Tailwind

- Sumber yang dipindai diatur di `@source` pada `resources/css/app.css` (views frontend/owner/components, `app/Enums`).
- Tulis kelas sebagai string utuh (`'bg-emerald-50 text-emerald-700'`), jangan `'bg-'.$warna.'-50'`.

## CDN / domain baru & CSP

1. Utamakan paket npm lewat Vite (contoh: Lucide dipasang via npm, bukan unpkg).
2. Bila harus CDN: tambahkan host ke konstanta `SCRIPT_HOSTS`/`STYLE_HOSTS`/`FONT_HOSTS`/`FRAME_HOSTS` di `app/Http/Middleware/SecurityHeaders.php` (atau `SECURITY_CSP_EXTRA_HOSTS`), pin versi, beri `integrity` + `crossorigin` bila memungkinkan.
3. Buka halaman, cek console: tidak boleh ada CSP violation. Debug sementara: `SECURITY_CSP_REPORT_ONLY=true`.

## Checklist

- [ ] `npm run build` sukses, halaman dicek desktop & lebar 390 px (tidak ada scroll horizontal)
- [ ] Gambar punya `alt` bermakna, `width`/`height`, `loading="lazy"` di bawah fold
- [ ] Satu `<h1>` per halaman, kontras teks memadai
- [ ] Tidak ada error console / CSP violation

## Hindari

- Menyalakan Echo/Reverb di halaman publik (koneksi gagal = error console).
- Memakai `@latest` dari CDN.
