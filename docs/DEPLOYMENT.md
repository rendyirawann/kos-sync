# Checklist Deployment Production

## 1. Environment

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=error`
- [ ] `APP_URL=https://domain-anda` (persis sama dengan yang dibuka pengunjung)
- [ ] `APP_KEY` baru (`php artisan key:generate --show`), jangan salin dari lokal
- [ ] Kredensial DB, SMTP (`MAIL_MAILER=smtp`), Reverb acak & unik
- [ ] `SESSION_SECURE_COOKIE=true`; `SECURITY_HSTS=true` **setelah** HTTPS terbukti berjalan
- [ ] `TRUSTED_PROXIES` diisi IP proxy (Cloudflare/nginx) bila ada
- [ ] `KOS_WHATSAPP`, `KOS_NOTIFICATION_EMAIL`, instruksi pembayaran (atau isi dari Pengaturan Kos)
- [ ] `KOS_DEMO_TESTIMONIALS=false`; seeder demo tidak berjalan (hanya di `local`)
- [ ] Opsional: `KOS_WA_GATEWAY=fonnte` + `FONNTE_TOKEN`; `TURNSTILE_*`

## 2. Server web

- [ ] Document root = folder `public/`
- [ ] HTTPS aktif (Let's Encrypt / Cloudflare Full Strict)
- [ ] PHP: `expose_php=Off`, `upload_max_filesize` & `post_max_size` ≥ 8M, ekstensi `pdo_pgsql gd intl zip sodium`
- [ ] Apache: `AllowOverride All` agar `public/.htaccess` & `storage/app/public/.htaccess` berlaku.
      Nginx: tolak dotfile, matikan eksekusi PHP di `/storage`, `autoindex off`.

Contoh nginx untuk folder unggahan:

```nginx
location ^~ /storage/ { location ~ \.php$ { deny all; } }
location ~ /\.(?!well-known) { deny all; }
```

## 3. Deploy

```bash
git pull --ff-only
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan optimize          # config, route, view, event cache
php artisan l5-swagger:generate   # dokumen Swagger (production tidak membuat ulang otomatis)
php artisan queue:restart
```

## 4. Proses latar

Supervisor untuk antrean (email notifikasi & pengingat):

```ini
[program:kos-sync-queue]
command=php /var/www/kos-sync/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=1
stdout_logfile=/var/www/kos-sync/storage/logs/queue.log
```

Cron untuk penjadwal (`billing:run` 08.00 WIB, `bookings:expire` tiap 15 menit):

```cron
* * * * * cd /var/www/kos-sync && php artisan schedule:run >> /dev/null 2>&1
```

Opsional: `php artisan reverb:start` via supervisor untuk realtime panel admin.

## 5. Izin & backup

- [ ] `storage/` dan `bootstrap/cache/` writable oleh user web, sisanya read-only
- [ ] Backup harian database (`pg_dump`) + folder `storage/app` (foto & bukti bayar), simpan di luar server, uji restore berkala

## 6. Setelah go-live

- [ ] Ganti password Superadmin, hapus akun uji
- [ ] Cek header di securityheaders.com (target A) dan console browser bebas CSP violation
- [ ] Daftarkan `https://domain/sitemap.xml` di Google Search Console
- [ ] Pastikan `robots.txt` mengizinkan halaman publik (otomatis bila `APP_ENV=production`)
- [ ] Buka `/api/documentation`: tamu harus diarahkan ke login; hanya akun pemilik/pengelola yang bisa melihat
- [ ] Uji alur: ajukan sewa → konfirmasi → bayar → verifikasi; cek email terkirim dari antrean
