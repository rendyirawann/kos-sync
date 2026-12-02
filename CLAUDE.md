# Kos Sync — panduan untuk Claude Code

Aplikasi **milik satu pemilik kos** (bukan SaaS): iklan kamar kosong di landing page, pengajuan sewa,
konfirmasi via WhatsApp (wa.me) & email, konfirmasi pembayaran lewat form + unggah bukti, dan
**penagihan sewa bulanan otomatis** (pengingat H-3/H-1/H-0 & saat terlambat) agar pemilik tidak menagih langsung.
Bahasa UI, pesan validasi, dan dokumentasi: **Bahasa Indonesia**. Nama class/method/variabel: Inggris.

## Tech stack

- PHP 8.4 · Laravel 12 · PostgreSQL (test: SQLite in-memory)
- Publik & panel **Kelola Kos**: Blade + Tailwind CSS 4 + Alpine.js 3 + Lucide (npm, bukan CDN) via Vite 7 — entry `resources/js/frontend.js`
- Panel sistem lama: tema Metronic (Bootstrap 5 + jQuery + DataTables), **tidak** memakai Vite
- Spatie Permission/Activitylog, Laravel Reverb, Socialite, Laravel Boost (MCP `laravel-boost`)

## Perintah

```bash
composer install && npm install                       # dependensi
php artisan migrate --seed && php artisan storage:link
php artisan serve --port=8881                         # app  (http://127.0.0.1:8881)
npm run dev | npm run build                           # aset
php artisan queue:work                                # email notifikasi (antrean database)
php artisan schedule:work                             # billing:run 08.00, bookings:expire /15 menit
php artisan test                                      # semua test harus lulus
./vendor/bin/pint                                     # format (preset laravel)
./vendor/bin/phpstan analyse                          # Larastan level 5 — wajib 0 error
npm run lint && npm run format:check                  # ESLint + Prettier (resources/js)
php artisan boost:update                              # sinkron .ai/ → CLAUDE.md & .claude/skills
```

## Peta kode

| Lokasi | Isi |
|---|---|
| `app/Services/BookingService.php` | Alur pesanan: submit → confirm → submitPayment → verifyPayment → complete; lock kamar |
| `app/Services/BillingService.php` | Tagihan bulanan, jadwal pengingat, ringkasan pemilik, tandai lunas |
| `app/Enums/*` | Status (Booking/Room/Invoice/Payment) + label & warna — pakai enum, bukan string |
| `app/Support/KosSettings.php` | Pengaturan bisnis (tabel `settings` prefix `kos_` → fallback `config/kos.php`) |
| `app/Support/WhatsApp.php` | Normalisasi nomor & link wa.me berisi pesan siap kirim |
| `app/Http/Controllers/Frontend` | Halaman publik; `Backend/Kos` = panel Kelola Kos; `Backend/*` lain = panel sistem |
| `app/Http/Requests/{Kos,Public,Auth}` | FormRequest dengan `attributes()`/`messages()` Bahasa Indonesia |
| `app/Policies` | `ManagesKos` (permission `kos.manage`), `BookingPolicy` (`booking.manage`); gate `owner.access` |
| `app/Http/Middleware/SecurityHeaders.php` | CSP & header keamanan (satu-satunya tempat mengatur CSP) |
| `app/Http/Middleware/ProtectAgainstSpam.php` + `<x-honeypot />` | Honeypot + time-trap (alias `antispam`) |
| `resources/views/frontend/layout.blade.php` | Layout publik; `frontend/partials/header.blade.php` dipakai juga oleh panel |
| `resources/views/owner/layout.blade.php` | Layout panel Kelola Kos (sidebar, badge) |
| `resources/views/partials/seo.blade.php` | Meta SEO bersama; `partials/meta.blade.php` = versi noindex untuk area privat |
| `resources/views/errors/` | Halaman error mandiri (CSS inline, tanpa DB/Vite/session) |
| `resources/views/components/{owner,frontend}` | Komponen UI (badge, field, gallery, property-card, photo) |
| `config/kos.php`, `config/seo.php`, `config/security.php` | Konfigurasi bisnis, SEO, keamanan |
| `tests/Feature` | BookingFlow, Billing, OwnerPanel, SecurityAndSeo |

## Aturan wajib

1. **Jangan pernah menampilkan isi `.env`** (password DB/SMTP, APP_KEY, token) di output, log, atau commit.
2. Controller tipis → validasi di **FormRequest** → logika di **Service** dalam `DB::transaction()` → otorisasi lewat **Policy/Gate**.
3. Setiap route admin di dalam grup `auth` + `can:*`; aksi tulis memakai `throttle:write`. Form publik: `throttle:booking` + `antispam` + `<x-honeypot />`.
4. Link untuk penyewa (status pesanan, tagihan) **selalu signed URL** (`trackingUrl()`, `payUrl()`).
5. Query: Eloquent/binding saja, input sort/filter di-whitelist, tidak ada `{!! !!}` untuk data pengguna.
6. Upload: `image|mimes:jpg,jpeg,png,webp`, nama acak + `guessExtension()`, **tolak SVG**; bukti bayar di disk `local` (privat).
7. Model: `$fillable` eksplisit, cast enum/tanggal; non-production memakai `preventLazyLoading` → selalu eager load.
8. Teks UI pakai `config('app.name')` / `$brand[...]`, jangan hardcode nama aplikasi.
9. Jangan mengubah CSP tanpa membuka halaman terkait dan memeriksa console browser; tambah domain lewat konstanta di `SecurityHeaders` atau `SECURITY_CSP_EXTRA_HOSTS`.
10. Kelas Tailwind baru di file PHP harus berupa string literal utuh (Tailwind memindai `resources/views`, `app/Enums`).
11. Notifikasi email: `ShouldQueue` + `afterCommit()`. Data contoh memakai `@example.test`.
12. Setelah mengubah kode: `pint`, `phpstan` (0 error), `php artisan test`, `npm run build` bila menyentuh view/JS/CSS.
13. Commit memakai Conventional Commits (`feat:`, `fix:`, `refactor:`, `docs:`, `style:`, `test:`, `chore:`).

## Alur kerja

- Pekerjaan besar: brainstorming → rencana → eksekusi bertahap → verifikasi (pakai plugin **superpowers** bila terpasang).
- Error/bug: debugging sistematis — reproduksi dengan test dulu, baru perbaiki.
- Sebelum menyatakan selesai: jalankan semua perintah verifikasi di atas dan, untuk perubahan UI, buka halamannya.
- Dokumentasi versi Laravel/paket: gunakan tool MCP `laravel-boost` (search-docs) atau context7.

## Skill project (`.ai/skills/` → `.claude/skills/`)

| Skill | Kapan dipakai |
|---|---|
| `laravel-feature` | Membuat modul/CRUD baru end-to-end |
| `code-standards` | Konvensi penamaan, arsitektur, PHPDoc |
| `security-review` | Checklist OWASP sebelum commit/merge |
| `validation-and-errors` | FormRequest, pesan ID, error per field, JSON 422, halaman error |
| `ui-and-branding` | Layout, komponen, warna brand, ikon, CSP untuk aset baru |
| `seo-page` | Halaman publik baru: meta, canonical, OG, JSON-LD, sitemap |
| `testing` | Pola feature test & factory |
| `deployment` | Checklist production |
| `project-setup` | Menjalankan ulang setup project dari template ini (idempoten) |

Plugin eksternal yang dianjurkan (lihat README): superpowers, example-skills (anthropics/skills), semgrep,
supply-chain-risk-auditor, ask-questions-if-underspecified.

## Dokumentasi

[README.md](README.md) · [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) · [docs/DATABASE.md](docs/DATABASE.md) ·
[docs/SECURITY.md](docs/SECURITY.md) · [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) · [docs/CHANGELOG.md](docs/CHANGELOG.md)

===

<laravel-boost-guidelines>
=== .ai/kos-sync-standards rules ===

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

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== laravel/v12 rules ===

# Laravel 12

- CRITICAL: ALWAYS use `search-docs` tool for version-specific Laravel documentation and updated code examples.
- This project uses the streamlined Laravel 11+ structure: register middleware, exceptions, and routing in `bootstrap/app.php` and service providers in `bootstrap/providers.php`. There is no `app/Http/Kernel.php` or `app/Console/Kernel.php`, and commands in `app/Console/Commands/` auto-register.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.

- Laravel 12 allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
