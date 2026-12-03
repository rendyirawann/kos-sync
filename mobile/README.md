# Kos Sync Mobile

Aplikasi Flutter untuk calon penyewa & penghuni: jelajah kos, ajukan sewa, lacak pesanan,
dan kirim bukti bayar (pembayaran awal maupun tagihan bulanan). Pemilik kos bisa masuk ke
**mode pemilik** untuk mengonfirmasi pesanan, memeriksa bukti bayar, dan menagih penghuni.
Data diambil dari API Laravel `/api/v1` di folder induk.

## Menjalankan

```bash
# 1. Server Laravel (folder induk)
php artisan serve --port=8881

# 2. Aplikasi
cd mobile
flutter pub get
flutter run                                              # emulator Android → http://10.0.2.2:8881
flutter run --dart-define=API_BASE_URL=https://kos.domain-anda.com   # server lain
```

Alamat server juga bisa diganti dari tab **Lainnya → Alamat server** (disimpan terenkripsi di perangkat).

### Debug di browser (Windows)

Jalankan `start-dev.bat` di folder induk. Satu jendela Windows Terminal berisi tab **Web**
(`php artisan serve` di http://127.0.0.1:8881), **Log**, **Mobile** (`flutter run -d web-server`
di http://127.0.0.1:5180, hot reload `r`, hot restart `R`), dan **Shell**.

- Port 5180 dipakai karena 5173 sudah dipakai Vite.
- Origin aplikasi web harus ada di `CORS_ALLOWED_ORIGINS` pada `.env` Laravel,
  mis. `http://127.0.0.1:8881,http://127.0.0.1:5180` (bat memberi peringatan bila belum).
- Pembukaan pertama butuh 1–2 menit (kompilasi). Bila layar tetap putih setelah refresh,
  tekan `R` di tab Mobile atau jalankan ulang `flutter run`.
- Ukuran ponsel/tablet: DevTools (F12) → *Toggle device toolbar* (Ctrl+Shift+M).
- VS Code: konfigurasi debug Chrome (breakpoint) bisa dibuat di `.vscode/launch.json` dengan
  `cwd: mobile` dan argumen `--web-port 5180 --dart-define=API_BASE_URL=http://127.0.0.1:8881`.

Pratinjau web satu origin dengan server lokal:

```bash
flutter build web --release --base-href /m/   # Git Bash: awali dengan MSYS_NO_PATHCONV=1
cp -r build/web ../public/m                    # buka http://127.0.0.1:8881/m/index.html
```

## Dokumentasi API (Swagger)

Buka http://127.0.0.1:8881/api/documentation saat server Laravel berjalan. Semua endpoint
`/api/v1` bisa dicoba langsung (**Try it out**). Untuk endpoint pemilik: jalankan
`POST /auth/login` dengan akun panel web, salin `token`, klik **Authorize**, lalu tempel tokennya.
Dokumen dibuat dari atribut `#[OA\...]` di `app/Http/Controllers/Api` dan `app/Http/Resources/V1`.

## Struktur

| Lokasi | Isi |
|---|---|
| `lib/core` | Konfigurasi server, klien API (Dio), penyimpanan aman, tema, formatter, validator, widget bersama |
| `lib/data` | Model, repository, provider Riverpod |
| `lib/features` | `explore` (daftar & detail kos), `booking` (form sewa, pesanan), `payment`, `more`, `splash`, `owner` (mode pemilik) |
| `lib/core/widgets/responsive.dart` | Breakpoint, padding halaman, grid adaptif, navigasi bawah ↔ NavigationRail |
| `lib/app/router.dart` | go_router: tab penyewa (Jelajah, Pesanan, Lainnya) & tab pemilik `/pemilik` (Ringkasan, Pesanan, Tagihan) |
| `tool/buat_ikon.py` | Generator logo/ikon aplikasi (Pillow) |
| `assets/fonts` | Plus Jakarta Sans (SIL OFL 1.1) |

## Ikon aplikasi

```bash
python tool/buat_ikon.py && dart run flutter_launcher_icons
```

## Verifikasi

```bash
flutter analyze && flutter test
```

## Catatan

- Penyewa tidak punya akun: pesanan dibuka dengan **kode pesanan + nomor WhatsApp**, disimpan di
  `flutter_secure_storage`.
- Mode pemilik: tab **Lainnya → Masuk sebagai pemilik**, memakai akun yang sama dengan panel web
  (butuh izin `owner.access`). Login menghasilkan token Sanctum ber-ability `owner` yang disimpan di
  `flutter_secure_storage`; token dicabut saat keluar, dan respons 401 otomatis mengeluarkan sesi.
- Kelola kamar, foto, dan pengaturan tetap lewat panel web **Kelola Kos**.
- Tata letak responsif: < 840px bilah navigasi bawah, ≥ 840px NavigationRail (berlabel ≥ 1200px).
