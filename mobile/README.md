# Kos Sync Mobile

Aplikasi Flutter untuk calon penyewa & penghuni: jelajah kos, ajukan sewa, lacak pesanan,
dan kirim bukti bayar (pembayaran awal maupun tagihan bulanan). Data diambil dari API publik
Laravel `/api/v1` di folder induk.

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

Pratinjau web satu origin dengan server lokal:

```bash
flutter build web --release --base-href /m/   # Git Bash: awali dengan MSYS_NO_PATHCONV=1
cp -r build/web ../public/m                    # buka http://127.0.0.1:8881/m/index.html
```

## Struktur

| Lokasi | Isi |
|---|---|
| `lib/core` | Konfigurasi server, klien API (Dio), penyimpanan aman, tema, formatter, validator, widget bersama |
| `lib/data` | Model, repository, provider Riverpod |
| `lib/features` | `explore` (daftar & detail kos), `booking` (form sewa, pesanan), `payment`, `more`, `splash` |
| `lib/app/router.dart` | go_router + 3 tab (Jelajah, Pesanan, Lainnya) |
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
- Pemilik kos memakai panel web **Kelola Kos** (tombol di tab Lainnya). Login pemilik di dalam
  aplikasi membutuhkan token API (mis. Laravel Sanctum) yang belum dipasang.
