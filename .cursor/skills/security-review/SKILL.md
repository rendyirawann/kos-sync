---
name: security-review
description: Gunakan sebelum commit/merge fitur di Kos Sync, atau saat diminta audit keamanan. Berisi checklist OWASP Top 10/ASVS L2 yang dipetakan ke file project (otorisasi, signed URL, upload, CSP, rate limit, anti-spam, logging).
---

# Review keamanan

Acuan lengkap: `docs/SECURITY.md`. Jalankan checklist ini terhadap diff yang akan di-commit.

## Langkah

1. Lihat perubahan: `git diff --stat` lalu baca file yang berubah.
2. Telusuri setiap route baru: `php artisan route:list --path=admin` — pastikan middleware `auth`, `can:*`, `throttle:*`.
3. Cocokkan dengan checklist di bawah; perbaiki temuan.
4. Jalankan `composer audit`, `npm audit --omit=dev`, `./vendor/bin/phpstan analyse`, `php artisan test`.
5. Bila plugin **semgrep** / **supply-chain-risk-auditor** terpasang, jalankan sebagai pelengkap.

## Checklist

**A01 Akses**
- [ ] Route admin di grup `auth` + `can:kos.manage|booking.manage|owner.access`
- [ ] FormRequest `authorize()` memanggil policy; aksi tanpa FormRequest memakai `Gate::authorize()`
- [ ] Anti-IDOR: data turunan di-scope (`Rule::exists(...)->where('property_id', …)`, `->scopeBindings()`)
- [ ] Link untuk penyewa memakai signed URL berbatas waktu (`URL::temporarySignedRoute`)

**A03 Injection & XSS**
- [ ] Raw SQL memakai binding (`whereRaw('LOWER(code) LIKE ?', [$like])`)
- [ ] Input sort/filter divalidasi (`Rule::enum`, `Rule::in`)
- [ ] Tidak ada `{!! !!}` untuk data pengguna
- [ ] Upload: `image|mimes:jpg,jpeg,png,webp|max`, nama acak, `guessExtension()`, bukan SVG; dokumen privat di disk `local`

**A04/A05 Desain & konfigurasi**
- [ ] Operasi stok kamar/status di `DB::transaction()` + `lockForUpdate()`
- [ ] Aksi berbahaya pakai konfirmasi + tercatat `ActivityRecorder`
- [ ] Domain eksternal baru didaftarkan di `SecurityHeaders` (bukan mematikan CSP)
- [ ] Tidak ada route debug/test tertinggal; `env()` hanya di `config/`

**A07 Autentikasi**
- [ ] Form publik baru: `throttle:booking` + `antispam` + `<x-honeypot />`
- [ ] Pesan error tidak membocorkan keberadaan akun/data

**A09 Logging**
- [ ] Event keamanan → `Log::channel('security')`; tidak mencatat password/token/data pribadi lengkap

**Rahasia**
- [ ] Tidak ada nilai `.env`, token, atau password di kode/commit (`git diff | grep -iE "password|secret|token"`)

## Kesalahan umum

- Menambahkan endpoint AJAX tanpa `can:*` karena "hanya dipakai dari halaman admin".
- Memakai `Route::get` untuk aksi yang mengubah data (rawan CSRF).
- Mengecek izin di Blade saja tanpa di controller.
