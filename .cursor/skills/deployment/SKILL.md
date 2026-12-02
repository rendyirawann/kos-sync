---
name: deployment
description: Gunakan saat menyiapkan atau menjalankan deploy Kos Sync ke server production - checklist environment, web server, perintah deploy, supervisor queue, cron scheduler, izin folder, backup, dan pemeriksaan setelah go-live.
---

# Deployment

Sumber lengkap: `docs/DEPLOYMENT.md`. Ringkasan langkah:

## 1. Pra-deploy (lokal)

```bash
./vendor/bin/pint --test && ./vendor/bin/phpstan analyse && php artisan test
npm run lint && npm run build
composer audit && npm audit --omit=dev
```

## 2. Environment production

`APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=error`, `APP_URL=https://…`, `SESSION_SECURE_COOKIE=true`,
`SECURITY_HSTS=true` (setelah HTTPS stabil), `TRUSTED_PROXIES` bila di balik proxy, `MAIL_MAILER=smtp`,
`KOS_DEMO_TESTIMONIALS=false`, kontak pemilik (`KOS_WHATSAPP`, `KOS_NOTIFICATION_EMAIL`), opsional `KOS_WA_GATEWAY=fonnte`.

## 3. Deploy

```bash
git pull --ff-only
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan optimize
php artisan queue:restart
```

## 4. Proses latar (wajib untuk email & penagihan otomatis)

- Supervisor: `php artisan queue:work --sleep=3 --tries=3 --max-time=3600`
- Cron: `* * * * * cd /path && php artisan schedule:run` → `billing:run` 08.00 WIB, `bookings:expire` tiap 15 menit.

## 5. Web server

Document root `public/`; `expose_php=Off`; Apache `AllowOverride All` (berlaku `.htaccess` dotfile & anti-PHP di `/storage`); nginx: tolak dotfile & PHP di `/storage`.

## 6. Setelah go-live

- securityheaders.com grade A, console bebas CSP violation
- Daftarkan sitemap di Google Search Console
- Uji alur sewa → konfirmasi → bayar → verifikasi, cek email terkirim
- Backup harian DB + `storage/app`

## Hindari

- Menjalankan `db:seed` demo di production (seeder demo hanya `APP_ENV=local`).
- `php artisan optimize` lalu lupa `optimize:clear` saat mengubah `.env`.
