---
name: project-setup
description: Jalankan saat folder ini disalin menjadi project Laravel baru, atau saat diminta "jalankan skill project-setup" - mengubah identitas project (nama, logo, favicon, SEO), mengeraskan keamanan, halaman error, tooling (Pint, Larastan, Boost), dokumentasi, CLAUDE.md, dan skill project. Aman dijalankan ulang (idempoten).
---

# Setup project baru dari base Laravel ini

## Cara menjalankan ulang dengan aman (idempoten)

Sebelum setiap bagian, **periksa kondisi saat ini lalu lewati bila sudah sesuai**:

| Bagian | Cek sebelum mengubah |
|---|---|
| Git | Sudah repo? Sudah ada branch `setup/<slug>`? Jangan buat ulang, lanjutkan di branch itu |
| Rename | `grep -ri` nama lama; hanya ganti yang masih tersisa |
| `.env` | Ubah key per baris (jangan timpa file); `key:generate` & Reverb hanya bila nilainya milik base/kosong |
| Logo/favicon | Regenerasi hanya bila `public/logo-icon.svg` belum mencerminkan PROJECT_SHORT/warna baru |
| Middleware | Perbaiki yang ada (`SecurityHeaders`, `BlockSuspiciousRequests`, `ProtectAgainstSpam`); jangan menambah duplikat |
| Migration/seeder | Seeder memakai `firstOrCreate`; jangan `migrate:fresh` di DB yang berisi data |
| Composer/npm | Pasang paket hanya bila belum ada di `composer.json`/`package.json` |
| Boost | `boost.json` → pastikan `"agents"` memuat `"claude_code"`; lalu `php artisan boost:update` |
| Docs/skill | Perbarui isi, jangan menduplikasi file |

### Catatan dari setup Kos Sync (Windows + Git Bash)

- `php artisan tinker` meminta "trust project" secara interaktif → pakai script PHP yang mem-bootstrap app.
- Git Bash mengubah argumen `/c` dan `/admin/...` jadi path Windows → awali perintah dengan `MSYS_NO_PATHCONV=1`.
- `php artisan boost:install --no-interaction` hanya memilih agent yang terdeteksi; set `"agents": ["claude_code", …]` di `boost.json` lalu jalankan ulang. Guideline ditulis ke `CLAUDE.md` hanya bila file itu sudah ada.
- `public/storage` harus symlink (`php artisan storage:link`); `.htaccess` anti-webshell diletakkan di `storage/app/public`.
- Raster logo: `npm i sharp png-to-ico` di folder sementara (bukan di project), render SVG → PNG/ICO/OG 1200×630.
- `composer require … -W` dapat menaikkan versi minor/patch banyak paket; jalankan test setelahnya dan laporkan.
- Gunakan `<x-honeypot />` + middleware `antispam` pada form publik & auth; time-trap 3 detik.

---

## PROMPT SETUP (bagian 0–16)

### 0. Deteksi identitas project otomatis

Kerjakan pertama. Jangan bertanya kecuali benar-benar tidak bisa disimpulkan.
- Ambil nama folder project (root workspace di htdocs), contoh "mail-sync".
- Turunkan: PROJECT_NAME (Title Case, "Mail Sync"), PROJECT_SLUG (kebab-case → composer, package.json, cookie, cache prefix), PROJECT_SHORT (inisial 1–3 huruf → ikon logo & favicon), DB_DATABASE (snake_case), APP_URL (pertahankan nilai .env).
- Susun PROJECT_DESCRIPTION (1–2 kalimat Bahasa Indonesia, ±155 karakter) dan 5–10 kata kunci dari nama folder, README, routes/, app/Models, app/Http/Controllers, migration, menu. Jika project masih template, susun dari arti nama.
- Pilih WARNA_UTAMA & WARNA_SEKUNDER yang cocok, kontras WCAG AA untuk teks putih di warna utama; selaraskan dengan primary tema bila ada.
- Semua pesan error & validasi Bahasa Indonesia.
- Tampilkan hasil deteksi (nama, slug, singkatan, deskripsi, keyword, warna) di awal, lalu lanjutkan.

### Aturan kerja (wajib)

1. Sebelum mengubah apa pun: buat branch `setup/<PROJECT_SLUG>` dan commit kondisi awal.
2. Audit dulu (bootstrap/app.php, config/, routes/, app/Http/Middleware, app/Providers, resources/views layouts/partials/auth/errors, resources/js, vite.config.js, public/). Base sudah punya middleware keamanan (SECURITY_*, RATE_LIMIT_*, CORS_*, TRUSTED_PROXIES) — perbaiki/lengkapi, jangan duplikasi.
3. Jangan menghapus fitur, route, atau logika bisnis; jangan mengubah di luar cakupan.
4. Jangan menampilkan nilai rahasia (.env password, APP_KEY, secret).
5. Tidak boleh ada white screen, error 500, error JS di console, CSP violation, aset 404, atau tombol yang tidak berfungsi.
6. Tampilkan rencana singkat, kerjakan bertahap (commit per bagian), beri laporan akhir.
7. Manfaatkan skill/plugin yang terpasang (superpowers, frontend-design, webapp-testing, semgrep, supply-chain-risk-auditor, skill-creator, Laravel Boost); bila tidak ada, lanjutkan tanpa.

### 1. Rename & identitas

- Cari semua sisa nama lama (case-insensitive): "StarterTemp", nama folder base lama, "Laravel" di title/meta/footer. Ganti ke PROJECT_NAME/SLUG.
- `.env` & `.env.example`: APP_NAME, DB_DATABASE, MAIL_FROM_NAME="${APP_NAME}", SESSION_COOKIE=<slug>_session, CACHE_PREFIX=<slug>_cache, APP_DESCRIPTION. `.env.example` tanpa secret asli.
- `php artisan key:generate`; REVERB_APP_ID/KEY/SECRET acak baru.
- composer.json name+description, package.json name, README.md, fallback config/app.php.
- Navbar, sidebar, auth, template email, footer: `config('app.name')`.
- Footer: `&copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.` (APP_TIMEZONE=Asia/Jakarta).

### 2. Logo & favicon

- Logo SVG baru dari PROJECT_SHORT + warna: logo.svg, logo-icon.svg, logo-light.svg.
- Generate: favicon.ico (16/32/48), favicon.svg, favicon-32x32.png, apple-touch-icon.png (180), android-chrome-192/512, og-image.png (1200×630), site.webmanifest.
- Ganti semua referensi lama; hapus file lama yang tak terpakai; cache busting `?v=filemtime`.

### 3. Security headers — grade A, tidak terlalu ketat

Satu middleware global, diatur dari .env:
- CSP: default-src 'self'; script-src 'self' 'unsafe-inline' + CDN yang ditemukan (+ 'unsafe-eval' hanya bila Alpine/Vue runtime); style-src 'self' 'unsafe-inline' https:; img-src 'self' data: blob: https:; font-src 'self' data: https:; connect-src 'self' + Reverb ws/wss host:port + API/CDN; media-src 'self' data: blob: https:; frame-src 'self' + embed yang dipakai; frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'. APP_ENV=local: tambah Vite dev (localhost/127.0.0.1:5173, http & ws). Scan blade/js/css untuk domain eksternal + SECURITY_CSP_EXTRA_HOSTS. Tanpa nonce/strict-dynamic. SECURITY_CSP_REPORT_ONLY tersedia (default false).
- X-Content-Type-Options nosniff; X-Frame-Options SAMEORIGIN; Referrer-Policy strict-origin-when-cross-origin; Permissions-Policy hanya mematikan yang jelas tak dipakai; HSTS hanya bila SECURITY_HSTS=true dan HTTPS; hapus X-Powered-By (+ catatan expose_php=Off).
- Jangan pasang COEP/COOP/CORP ketat. Header berlaku juga di halaman error & JSON. Jangan memblokir /build, /css, /js, /images, /fonts, /storage, favicon, manifest, robots.txt, sitemap.xml.

### 4. Anti throttle berlebihan

- Rate limiter bernama dari RATE_LIMIT_* (web, login, password, write, api); longgar untuk user normal, ketat di login & reset password.
- Key per user ID bila login, per IP bila guest; login per email+IP.
- Aset statis, sitemap, robots, health check, broadcasting/auth, polling internal tidak kena limiter ketat.
- TrustProxies benar; 429 dengan Retry-After dan pesan jelas.

### 5. Anti injection

- Audit DB::raw/whereRaw/selectRaw/orderByRaw/DB::statement → binding. Sort/filter whitelist.
- Audit `{!! !!}`. Semua input lewat FormRequest/validate(). `$fillable`, bukan `$guarded = []`.
- Upload: mimes + max, nama acak, simpan di storage, tolak .php/.phtml/.svg/.html, .htaccess anti-PHP di folder upload publik.
- SECURITY_BLOCK_SUSPICIOUS hanya memeriksa URL/query string, bukan body form; uji tanpa false positive.

### 6. Anti error CSRF (419)

- Semua form POST/PUT/PATCH/DELETE punya @csrf (+@method). `<meta name="csrf-token">` di semua layout; axios/fetch/jQuery kirim X-CSRF-TOKEN.
- APP_URL, SESSION_DOMAIN=null, SESSION_SECURE_COOKIE konsisten; peringatkan bila akses localhost tapi APP_URL 127.0.0.1.
- Tabel sessions ada. Tangani 419 dengan pesan "Sesi kedaluwarsa, silakan muat ulang" + tombol reload. Pengecualian CSRF hanya untuk webhook.

### 7. Anti spam

- Form publik (login, register, lupa password, kontak): honeypot + time-trap (< 3 detik ditolak diam-diam) + rate limit.
- Cloudflare Turnstile opsional (TURNSTILE_ENABLED=false default). Throttle pengiriman email.

### 8. Anti defacement

- Document root public/; .env, .git, composer.*, storage/logs tak bisa diakses; Options -Indexes.
- Semua route ubah konten: auth + policy/gate; laporkan route tanpa auth. Catatan production di .env.example. SRI + crossorigin untuk CDN bila memungkinkan.

### 9. SEO

- config/seo.php (APP_NAME, APP_DESCRIPTION, SEO_KEYWORDS, SEO_OG_IMAGE) + `partials/seo.blade.php` di semua layout publik; override via @section('title'|'meta_description'|'og_image').
- `<html lang="id">`, charset, viewport, title "Judul | NAME" (beranda "NAME — tagline", ±60), description ±155, keywords, author, theme-color, canonical tanpa query tracking, Open Graph (og:locale id_ID), Twitter summary_large_image, JSON-LD Organization + WebSite (+ WebApplication).
- robots.txt (Disallow area privat + Sitemap), sitemap.xml dinamis (publik GET saja, lastmod, cache, tanpa rate limit).
- noindex,nofollow (meta + X-Robots-Tag) untuk auth, admin, error, dan seluruh situs bila APP_ENV ≠ production.
- Satu h1, heading berurutan, alt bermakna, lazy-loading, width/height gambar, Vite build, preconnect font. Buat beranda publik bila belum ada.

### 10. Halaman error

- `errors/layout.blade.php` mandiri (CSS inline, tanpa @vite/DB/auth/session): logo SVG inline, nama app, kode, judul, pesan, tombol Kembali & Beranda, footer tahun berjalan, noindex.
- 400, 401, 403, 404, 405, 408, 413, 419, 422, 429, 500, 502, 503, 504 dengan pesan Indonesia. 4xx tampilkan pesan abort() developer; 5xx tidak.
- Validasi 422: web redirect back withInput + error per field + ringkasan; JSON {message, errors}; lang/id/validation.php lengkap; APP_LOCALE=id, APP_FALLBACK_LOCALE=en, APP_FAKER_LOCALE=id_ID.
- bootstrap/app.php withExceptions(): JSON {status, message, errors?} untuk request JSON, view errors.* untuk web.

### 11. Standar keamanan (OWASP Top 10 & ASVS L2)

A01 auth + policy/gate, anti-IDOR, role terpusat · A02 cast encrypted untuk data sensitif, $hidden, hashed password, cookie HttpOnly/SameSite/Secure, SESSION_ENCRYPT · A03 (bagian 5) · A04 konfirmasi + otorisasi + log untuk aksi berbahaya, signed URL · A05 APP_DEBUG=false, tanpa route debug, config() bukan env(), .env tidak ter-commit · A06 composer audit & npm audit · A07 Password::defaults (min 8, besar-kecil, angka, uncompromised di production), regenerate sesi, pesan generik, token reset 60 menit, throttle per email+IP · A08 SRI, lock file, verifikasi signature webhook · A09 log keamanan terpisah (daily 30 hari), tanpa password/token · A10 validasi URL & tolak IP privat bila ada fetch URL. Mass assignment: preventSilentlyDiscardingAttributes. Tulis docs/SECURITY.md.

### 12. Standar kode

- Deteksi stack & versi; ikuti konvensi versi tersebut (Laravel 11/12: bootstrap/app.php).
- Pint preset laravel (commit terpisah "style: apply pint"); Larastan ≥ level 5; ESLint + Prettier; tanpa console.log.
- Controller tipis, FormRequest, Service/Action + DB::transaction, Policy, Enum, API Resource, Job/Queue, eager loading + preventLazyLoading, local scope, config/, Blade component, migration dengan FK & index.
- Type hint, constructor promotion, readonly, match, early return. Konvensi penamaan Laravel. Conventional Commits.

### 13. Dokumentasi

PHPDoc Bahasa Indonesia di class & method publik; .env.example berkomentar; README (deskripsi, fitur, stack, kebutuhan, instalasi, .env, menjalankan serve/vite/reverb/queue/schedule, testing, struktur, skill/plugin, link docs); docs/ARCHITECTURE.md, DATABASE.md (ERD Mermaid), SECURITY.md, DEPLOYMENT.md, API.md (bila ada routes/api.php), CHANGELOG.md (Keep a Changelog).

### 14. AI tooling

- `composer require laravel/boost --dev` + `php artisan boost:install` (Claude Code: guidelines + skills + MCP). Bila interaktif tak bisa dijawab, minta user menjalankan manual.
- MCP laravel-boost di .mcp.json.
- Guideline kustom di `.ai/guidelines/*.md`, skill di `.ai/skills/<nama>/SKILL.md`, lalu `php artisan boost:update`.
- Laporkan plugin terpasang/belum (superpowers, example-skills, semgrep, supply-chain-risk-auditor, ask-questions-if-underspecified) + perintah /plugin. Jangan memasang dari sumber lain tanpa persetujuan.

### 15. CLAUDE.md & skill project

- CLAUDE.md (di luar blok `<laravel-boost-guidelines>`), ±100–150 baris: ringkasan, stack, perintah, struktur, aturan wajib, alur kerja, daftar skill & docs.
- Skill dengan frontmatter `name` + `description`, isi: tujuan, langkah, contoh kode nyata (path), checklist, kesalahan umum: laravel-feature, code-standards, security-review, validation-and-errors, ui-and-branding, seo-page, testing, deployment, project-setup.
- `php artisan boost:update`. .gitignore: commit CLAUDE.md, .ai/, .claude/skills/, .claude/settings.json, .mcp.json; abaikan .claude/settings.local.json.

### 16. Verifikasi (wajib sebelum selesai)

1. composer install, npm install, npm run build tanpa error.
2. optimize:clear → config:cache, route:cache, view:cache → optimize:clear.
3. migrate --pretend & route:list tanpa error.
4. pint --test lulus; phpstan lulus.
5. composer audit, npm audit --omit=dev (+ semgrep): tidak ada high/critical yang belum dilaporkan.
6. php artisan test: header keamanan, status tiap halaman error, validasi 422 web & JSON, @csrf, honeypot, route terproteksi (302/401 & 403), robots & sitemap 200, meta SEO beranda.
7. `php artisan serve --port=8881` lalu `curl -I` halaman, aset build, favicon, sitemap.
8. Buka beranda, login, dashboard: tanpa CSP violation/error console.
9. Uji tiap kode error via route sementara (hapus setelah uji / di dalam test).
10. grep: tidak ada nama lama, logo lama, atau secret di file ter-commit.
11. Validasi SKILL.md (frontmatter, path valid, terlihat di .claude/skills), link CLAUDE.md & docs valid.
12. Laporan akhir: identitas, file per bagian, temuan keamanan + perbaikan, hasil pint/phpstan/audit/test, skill project, status plugin, tindakan manual (php.ini, web server, HTTPS, Cloudflare, Search Console).
