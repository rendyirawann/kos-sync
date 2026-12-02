---
name: testing
description: Gunakan saat menulis atau menjalankan test di Kos Sync - pola feature test, seeder data contoh, factory, notifikasi palsu, signed URL, anti-spam token, dan target minimal sebelum commit.
---

# Testing

Runner: PHPUnit via `php artisan test` (SQLite in-memory, lihat `phpunit.xml`; antrean `sync`, mail `array`).

## Pola dasar

```php
class FooTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, FacilitySeeder::class, KosDemoSeeder::class]);
        Notification::fake();
        Storage::fake('local');      // bukti bayar
        Storage::fake('public');     // foto kos
        config(['kos.whatsapp' => '6281200000000', 'kos.notification_email' => 'pemilik@example.test']);
    }
}
```

## Resep

- **User berizin**: `$u = User::factory()->create(); $u->givePermissionTo('booking.manage');` atau `assignRole(Role::findByName('Superadmin'))`.
- **Form publik (anti-spam)**: sertakan
  `ProtectAgainstSpam::TIMESTAMP_FIELD => Crypt::encryptString((string) (time() - 10))` dan honeypot kosong.
- **Signed URL**: `$this->get($booking->trackingUrl())`; tanpa tanda tangan harus `assertForbidden()`.
- **Waktu**: `Carbon::setTestNow('2027-01-29 08:00:00')` untuk jadwal tagihan/pengingat.
- **Notifikasi**: `Notification::assertSentOnDemand(InvoiceReminder::class)`.
- **Route sementara** untuk menguji error: daftarkan di `setUp()` test (lihat `SecurityAndSeoTest`), jangan di `routes/`.
- Factory tersedia: User, Facility, Property, RoomType, Room, Booking, Payment.

## Suite yang ada (`tests/Feature`)

| File | Cakupan |
|---|---|
| `BookingFlowTest` | Alur sewa lengkap, double booking, honeypot, validasi ID, otorisasi |
| `BillingTest` | Pembuatan tagihan, jadwal pengingat, bayar & verifikasi, tandai lunas, command |
| `OwnerPanelTest` | Semua halaman panel 200, CRUD kos/tipe kamar, pengaturan |
| `SecurityAndSeoTest` | Header, 14 halaman error, JSON 422, CSRF/honeypot, proteksi route, robots/sitemap/SEO |

## Target minimal untuk fitur baru

- Halaman render 200; guest → redirect login; user tanpa izin → 403.
- Validasi gagal (web & JSON) dan jalur sukses.
- Aturan bisnis utama + efek samping (status, notifikasi, file).

## Menjalankan

```bash
php artisan test                         # semua
php artisan test --filter=BillingTest    # satu file
```
Semua test wajib lulus sebelum commit, bersama Pint & PHPStan.

## Hindari

- Mengandalkan data database lokal (pakai `RefreshDatabase` + seeder).
- Menjalankan antrean/mail sungguhan di test.
