# Panduan Deploy Kos Sync ke Server

Panduan langkah demi langkah memasang Kos Sync di **VPS Ubuntu 24.04** dari server kosong sampai
online dengan HTTPS. Semua perintah bisa disalin langsung; ganti nilai contoh berikut dengan milik Anda:

| Contoh di panduan | Ganti dengan |
|---|---|
| `kos.domain-anda.com` | domain/subdomain Anda |
| `kos` | nama user Linux untuk aplikasi (boleh tetap `kos`) |
| `/var/www/kos-sync` | folder aplikasi (boleh tetap) |
| `PASSWORD_DB_KUAT` | kata sandi database acak (mis. hasil `openssl rand -base64 24`) |

> **Shared hosting / cPanel tidak dianjurkan.** Kos Sync butuh PHP 8.4, PostgreSQL, *queue worker*
> yang terus berjalan (email notifikasi), dan cron tiap menit (penagihan otomatis).

Daftar isi:
[1. Kebutuhan](#1-kebutuhan) ·
[2. Siapkan server](#2-siapkan-server) ·
[3. Pasang paket](#3-pasang-paket) ·
[4. Database](#4-database) ·
[5. Ambil kode](#5-ambil-kode) ·
[6. File .env](#6-file-env) ·
[7. Install & build](#7-install--build) ·
[8. PHP-FPM](#8-php-fpm) ·
[9. Nginx](#9-nginx) ·
[10. HTTPS](#10-https) ·
[11. Queue & scheduler](#11-queue--scheduler) ·
[12. Setelah online](#12-setelah-online) ·
[13. Update berikutnya](#13-update-berikutnya) ·
[14. Backup](#14-backup) ·
[15. Aplikasi mobile](#15-aplikasi-mobile) ·
[16. Realtime Reverb (opsional)](#16-realtime-reverb-opsional) ·
[17. Masalah umum](#17-masalah-umum)

---

## 1. Kebutuhan

- VPS Ubuntu 24.04, minimal **1 vCPU / 2 GB RAM / 20 GB disk** (1 GB RAM bisa, wajib pakai swap di langkah 2).
- Domain yang sudah diarahkan ke server: buat **A record** `kos.domain-anda.com` → IP VPS.
  Cek dari komputer Anda: `ping kos.domain-anda.com` harus menampilkan IP VPS.
- Akun SMTP untuk email notifikasi (mis. email hosting domain, Brevo, Mailgun, Gmail App Password).
- Nomor WhatsApp pemilik (format `62…`).

Versi yang dipasang: PHP 8.4, PostgreSQL 16, Nginx, Node.js 22, Composer 2, Supervisor.

---

## 2. Siapkan server

Masuk sebagai root (`ssh root@IP-VPS`), lalu:

```bash
apt update && apt upgrade -y
timedatectl set-timezone Asia/Jakarta

# User khusus aplikasi (PHP, queue, dan cron berjalan sebagai user ini)
adduser --disabled-password --gecos "" kos

# Firewall: hanya SSH, HTTP, HTTPS
apt install -y ufw
ufw allow OpenSSH
ufw allow 'Nginx Full' 2>/dev/null || { ufw allow 80/tcp; ufw allow 443/tcp; }
ufw --force enable
```

Bila RAM ≤ 2 GB, tambahkan swap agar `npm run build` dan `composer install` tidak gagal:

```bash
fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
echo '/swapfile none swap sw 0 0' >> /etc/fstab
```

---

## 3. Pasang paket

```bash
# PHP 8.4 (Ubuntu 24.04 bawaannya 8.3, jadi pakai PPA ondrej)
apt install -y software-properties-common
add-apt-repository -y ppa:ondrej/php
apt update
apt install -y php8.4-fpm php8.4-cli php8.4-pgsql php8.4-mbstring php8.4-xml php8.4-curl \
  php8.4-zip php8.4-gd php8.4-intl php8.4-bcmath php8.4-opcache

# Web server, database, proses latar, alat bantu
apt install -y nginx postgresql postgresql-contrib supervisor git unzip curl

# Node.js 22 (untuk build aset CSS/JS)
curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
apt install -y nodejs

# Composer
curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm /tmp/composer-setup.php
```

Cek versi:

```bash
php -v        # PHP 8.4.x
node -v       # v22.x
composer -V   # Composer 2.x
psql --version
```

---

## 4. Database

```bash
sudo -u postgres psql
```

Di dalam `psql` (ganti `PASSWORD_DB_KUAT`):

```sql
CREATE USER kos_sync WITH PASSWORD 'PASSWORD_DB_KUAT';
CREATE DATABASE kos_sync OWNER kos_sync ENCODING 'UTF8';
\q
```

PostgreSQL hanya mendengarkan `localhost` secara bawaan; biarkan begitu (jangan buka port 5432 ke internet).

---

## 5. Ambil kode

```bash
mkdir -p /var/www/kos-sync
chown kos:kos /var/www/kos-sync

sudo -iu kos
git clone https://github.com/rendyirawann/kos-sync.git /var/www/kos-sync
cd /var/www/kos-sync
```

> Mulai dari sini, perintah dijalankan sebagai user **`kos`** di folder `/var/www/kos-sync`
> (prompt `kos@…`), kecuali ditulis `sudo` / "sebagai root".

---

## 6. File .env

```bash
cp .env.example .env
php artisan key:generate
nano .env
```

Ubah nilai berikut (yang tidak disebut biarkan bawaan):

```dotenv
APP_NAME="Kos Sync"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://kos.domain-anda.com
LOG_LEVEL=error

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=kos_sync
DB_USERNAME=kos_sync
DB_PASSWORD=PASSWORD_DB_KUAT

SESSION_SECURE_COOKIE=true

# Email notifikasi pesanan & pengingat tagihan
MAIL_MAILER=smtp
MAIL_HOST=smtp.penyedia-anda.com
MAIL_PORT=587
MAIL_USERNAME=user-smtp
MAIL_PASSWORD=password-smtp
MAIL_FROM_ADDRESS=noreply@domain-anda.com
MAIL_FROM_NAME="${APP_NAME}"

# Tanpa Reverb (lihat langkah 16 bila ingin realtime di panel sistem)
BROADCAST_CONNECTION=log

# Bisnis kos (bisa diubah lagi dari Kelola Kos → Pengaturan Kos)
KOS_WHATSAPP=6281234567890
KOS_NOTIFICATION_EMAIL=pemilik@domain-anda.com
KOS_DEMO_TESTIMONIALS=false

# Akun Superadmin pertama (dipakai sekali saat seeding)
SEED_SUPERADMIN_EMAIL=email-anda@domain-anda.com
SEED_SUPERADMIN_PASSWORD=
```

Catatan:

- `APP_KEY` sudah diisi oleh `key:generate`. **Jangan** menyalin `APP_KEY` dari komputer lokal.
- `APP_URL` harus persis sama dengan alamat yang dibuka pengunjung (dengan `https://`).
- `SEED_SUPERADMIN_PASSWORD` boleh dikosongkan: seeder akan membuat kata sandi acak dan menampilkannya
  **sekali** di terminal. Kalau diisi, hapus lagi nilainya setelah langkah 7.
- `SECURITY_HSTS` dan `TRUSTED_PROXIES` diatur di langkah 10.
- Lindungi file ini: `chmod 600 .env`.

---

## 7. Install & build

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build

php artisan migrate --force --seed   # tabel + peran/izin + Superadmin + fasilitas dasar
php artisan storage:link
php artisan l5-swagger:generate      # dokumentasi API di /api/documentation
php artisan optimize                 # cache config, route, view
```

- `--seed` **hanya untuk pemasangan pertama**. Data demo (kos contoh, foto, pesanan) tidak ikut;
  seeder demo hanya berjalan bila `APP_ENV=local`.
- Catat email & kata sandi Superadmin yang tampil (bila kata sandi dibuat acak).

Izin folder (aplikasi berjalan sebagai user `kos`, jadi cukup):

```bash
chmod -R u+rwX storage bootstrap/cache
chmod 600 .env
```

---

## 8. PHP-FPM

Buat pool PHP khusus yang berjalan sebagai user `kos` (sebagai **root**):

```bash
cat > /etc/php/8.4/fpm/pool.d/kos-sync.conf <<'EOF'
[kos-sync]
user = kos
group = kos
listen = /run/php/kos-sync.sock
listen.owner = www-data
listen.group = www-data
pm = dynamic
pm.max_children = 10
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3
EOF

# Batas unggah: form kos bisa membawa hingga 10 foto x 4 MB dalam satu kiriman
cat > /etc/php/8.4/fpm/conf.d/99-kos-sync.ini <<'EOF'
expose_php = Off
upload_max_filesize = 8M
post_max_size = 48M
max_file_uploads = 20
memory_limit = 256M
EOF

systemctl restart php8.4-fpm
```

---

## 9. Nginx

Sebagai **root**. Ganti `kos.domain-anda.com` pada baris `server_name` dengan domain Anda
**sebelum** menempel perintah ini:

```bash
cat > /etc/nginx/sites-available/kos-sync <<'EOF'
server {
    listen 80;
    listen [::]:80;
    server_name kos.domain-anda.com;

    root /var/www/kos-sync/public;
    index index.php;
    charset utf-8;
    server_tokens off;

    # Harus >= post_max_size PHP (10 foto x 4 MB)
    client_max_body_size 50m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Aset hasil Vite: nama file sudah ber-hash, aman di-cache lama
    location ^~ /build/ {
        expires 1y;
        access_log off;
        add_header Cache-Control "public, immutable";
        try_files $uri =404;
    }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/kos-sync.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    # Tidak ada file PHP lain yang boleh dijalankan (termasuk di /storage unggahan)
    location ~ \.php$ {
        return 404;
    }

    # Tolak dotfile (.env, .git, dll.)
    location ~ /\.(?!well-known).* {
        deny all;
    }

    error_page 404 /index.php;
}
EOF

ln -s /etc/nginx/sites-available/kos-sync /etc/nginx/sites-enabled/
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx
```

Catatan:

- Header keamanan (CSP, X-Frame-Options, dll.) sudah dikirim oleh Laravel; **jangan** menambahkannya
  lagi di Nginx agar tidak dobel.
- `robots.txt` dan `sitemap.xml` dibuat oleh Laravel; jangan membuat file statisnya di `public/`.

---

## 10. HTTPS

Mode production memaksa semua URL memakai `https://`, jadi pasang sertifikat **sebelum** membuka situs.
Sebagai **root**:

```bash
apt install -y certbot python3-certbot-nginx
certbot --nginx -d kos.domain-anda.com --redirect -m email-anda@domain-anda.com --agree-tos -n
```

Certbot menambah blok HTTPS ke konfigurasi Nginx dan memperpanjang sertifikat otomatis.
Cek perpanjangan: `certbot renew --dry-run`.

Buka `https://kos.domain-anda.com`; landing page harus tampil. Setelah HTTPS terbukti berjalan,
aktifkan HSTS (sebagai user `kos`):

```bash
# di .env
SECURITY_HSTS=true
```

```bash
php artisan optimize
```

**Memakai Cloudflare (proxy oranye)?** Set SSL/TLS ke **Full (strict)**, lalu di `.env` isi
`TRUSTED_PROXIES=*` agar Laravel membaca IP pengunjung & HTTPS dengan benar, kemudian `php artisan optimize`.

---

## 11. Queue & scheduler

Tanpa dua proses ini **email tidak terkirim** dan **tagihan bulanan tidak berjalan**.

Queue worker lewat Supervisor (sebagai **root**):

```bash
cat > /etc/supervisor/conf.d/kos-sync-queue.conf <<'EOF'
[program:kos-sync-queue]
command=php /var/www/kos-sync/artisan queue:work --sleep=3 --tries=3 --max-time=3600
directory=/var/www/kos-sync
user=kos
autostart=true
autorestart=true
stopwaitsecs=60
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/kos-sync/storage/logs/queue.log
EOF

supervisorctl reread && supervisorctl update
supervisorctl status   # kos-sync-queue harus RUNNING
```

Scheduler lewat cron (sebagai **root**):

```bash
crontab -u kos -e
```

Tambahkan baris:

```cron
* * * * * cd /var/www/kos-sync && php artisan schedule:run >> /dev/null 2>&1
```

Yang dijalankan scheduler: `bookings:expire` (tiap 15 menit, melepas pesanan yang tidak dibayar),
`billing:run` (08.00 WIB: buat tagihan & kirim pengingat H-3/H-1/H-0/terlambat), dan
`sanctum:prune-expired` (harian, hapus token aplikasi yang kedaluwarsa).
Cek: `php artisan schedule:list`.

---

## 12. Setelah online

1. Masuk ke `https://kos.domain-anda.com/admin/login` dengan akun Superadmin, lalu **ganti kata sandi**
   (menu profil). Hapus `SEED_SUPERADMIN_PASSWORD` dari `.env` bila tadi diisi.
2. **Kelola Kos → Pengaturan Kos**: nomor WhatsApp, email notifikasi, instruksi & skema pembayaran.
3. Tambahkan kos, tipe kamar, nomor kamar, dan foto. Kos baru tampil di landing page setelah dipublikasikan.
4. Uji alur lengkap dari HP: ajukan sewa → konfirmasi di panel → kirim bukti bayar → verifikasi.
   Pastikan email masuk (cek `storage/logs/queue.log` bila tidak).
5. Buka `/api/documentation` di jendela penyamaran: harus diarahkan ke halaman login.
6. Cek header keamanan di [securityheaders.com](https://securityheaders.com) (target A) dan pastikan
   console browser (F12) tidak menampilkan pelanggaran CSP.
7. Daftarkan `https://kos.domain-anda.com/sitemap.xml` di Google Search Console.

Opsional di `.env` (jalankan `php artisan optimize` setelah mengubah):

- WhatsApp otomatis tanpa klik: `KOS_WA_GATEWAY=fonnte` + `FONNTE_TOKEN=…`.
- Captcha form publik: `TURNSTILE_ENABLED=true` + `TURNSTILE_SITE_KEY` / `TURNSTILE_SECRET_KEY` (Cloudflare Turnstile).

---

## 13. Update berikutnya

Setiap ada perubahan yang sudah di-push ke GitHub, jalankan sebagai user `kos`:

```bash
cd /var/www/kos-sync
php artisan down --retry=15          # halaman perawatan sementara

git pull --ff-only
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force          # TANPA --seed
php artisan optimize
php artisan l5-swagger:generate
php artisan queue:restart            # worker memuat kode baru

php artisan up
```

Agar tidak mengetik ulang, simpan sebagai skrip:

```bash
cat > ~/deploy.sh <<'EOF'
#!/usr/bin/env bash
set -euo pipefail
cd /var/www/kos-sync
trap 'echo "DEPLOY GAGAL - situs masih mode perawatan. Perbaiki lalu jalankan: php artisan up"' ERR
php artisan down --retry=15
git pull --ff-only
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan l5-swagger:generate
php artisan queue:restart
php artisan up
echo "Deploy selesai."
EOF
chmod +x ~/deploy.sh
```

Lalu cukup `~/deploy.sh`. Bila ada langkah yang gagal, skrip berhenti dan situs **tetap** dalam mode
perawatan, supaya pengunjung tidak melihat versi yang setengah terpasang.

> **Mengubah `.env`?** Nilai lama masih tersimpan di cache. Selalu jalankan `php artisan optimize`
> setelah mengedit `.env`.

---

## 14. Backup

Data penting: **database** dan folder **`storage/app`** (foto kos & bukti bayar). Sebagai user `kos`:

```bash
mkdir -p ~/backup
cat > ~/backup.sh <<'EOF'
#!/usr/bin/env bash
set -euo pipefail
TGL=$(date +%F)
cd /var/www/kos-sync
export PGPASSWORD=$(grep '^DB_PASSWORD=' .env | cut -d= -f2- | tr -d '"')
pg_dump -h 127.0.0.1 -U kos_sync -Fc kos_sync > ~/backup/db-$TGL.dump
tar -czf ~/backup/storage-$TGL.tar.gz -C /var/www/kos-sync/storage app
find ~/backup -type f -mtime +14 -delete   # simpan 14 hari
EOF
chmod 700 ~/backup.sh
crontab -e
```

```cron
30 2 * * * /home/kos/backup.sh
```

Salin folder `~/backup` ke luar server secara berkala (mis. `rclone` ke Google Drive/S3, atau `scp` ke
komputer Anda). Backup yang hanya ada di server yang sama ikut hilang bila server rusak.

Pulihkan (uji sesekali di server percobaan):

```bash
pg_restore -h 127.0.0.1 -U kos_sync -d kos_sync --clean --if-exists ~/backup/db-2026-12-01.dump
tar -xzf ~/backup/storage-2026-12-01.tar.gz -C /var/www/kos-sync/storage
```

---

## 15. Aplikasi mobile

Aplikasi Flutter (`mobile/`) dibuild di komputer Anda, bukan di server. Arahkan ke domain production:

```bash
cd mobile
flutter build apk --release --dart-define=API_BASE_URL=https://kos.domain-anda.com
# hasil: mobile/build/app/outputs/flutter-apk/app-release.apk
```

- Aplikasi Android/iOS tidak terkena CORS; `CORS_ALLOWED_ORIGINS` hanya perlu diisi bila versi
  **web** aplikasi dihosting di domain lain.
- Login pemilik di aplikasi memakai akun yang sama dengan panel web; token berlaku 30 hari
  (`SANCTUM_EXPIRATION`).
- Pengguna juga bisa mengganti alamat server dari tab **Lainnya → Alamat server**.

---

## 16. Realtime Reverb (opsional)

Hanya dipakai fitur realtime di panel sistem lama (mis. paksa keluar sesi). Kos Sync tetap berjalan
normal tanpa ini (`BROADCAST_CONNECTION=log`). Bila ingin mengaktifkan:

```bash
php artisan reverb:install   # membuat REVERB_APP_ID/KEY/SECRET acak di .env
```

Di `.env`:

```dotenv
BROADCAST_CONNECTION=reverb
REVERB_HOST=kos.domain-anda.com
REVERB_PORT=443
REVERB_SCHEME=https
REVERB_SERVER_HOST=127.0.0.1
REVERB_SERVER_PORT=8080

VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

Lalu `npm run build && php artisan optimize`. Tambahkan ke blok `server` HTTPS di Nginx:

```nginx
location /app {
    proxy_http_version 1.1;
    proxy_set_header Host $http_host;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "Upgrade";
    proxy_pass http://127.0.0.1:8080;
}
```

Dan proses Supervisor (sebagai root), lalu `supervisorctl reread && supervisorctl update`:

```ini
[program:kos-sync-reverb]
command=php /var/www/kos-sync/artisan reverb:start --host=127.0.0.1 --port=8080
directory=/var/www/kos-sync
user=kos
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=/var/www/kos-sync/storage/logs/reverb.log
```

---

## 17. Masalah umum

| Gejala | Penyebab & solusi |
|---|---|
| **500 Server Error** | Lihat `storage/logs/laravel.log`. Sering karena `.env` salah ketik atau izin folder: `chmod -R u+rwX storage bootstrap/cache`. |
| **419 Page Expired** saat submit form | `APP_URL` tidak sama dengan alamat yang dibuka, atau `SESSION_SECURE_COOKIE=true` tapi situs dibuka lewat `http://`. |
| CSS/JS tidak tampil, "Vite manifest not found" | `npm run build` belum dijalankan. |
| Foto kos tidak tampil | `php artisan storage:link` belum dijalankan. |
| Unggah foto gagal / **413** | Naikkan `client_max_body_size` (Nginx) dan `post_max_size` (PHP), lalu reload keduanya. |
| Email tidak terkirim | `supervisorctl status` harus RUNNING; cek `storage/logs/queue.log` dan kredensial SMTP. |
| Tagihan bulanan tidak dibuat | Cron scheduler belum dipasang (`crontab -u kos -l`). |
| Perubahan `.env` tidak berlaku | Jalankan `php artisan optimize`. |
| `/api/documentation` kosong / error | Jalankan `php artisan l5-swagger:generate`. |
| Aplikasi mobile "tidak bisa terhubung" | Pastikan build memakai `API_BASE_URL=https://…` yang benar dan sertifikat HTTPS valid. |

Log yang berguna: `storage/logs/laravel.log`, `storage/logs/queue.log`, `/var/log/nginx/error.log`,
`journalctl -u php8.4-fpm`.
