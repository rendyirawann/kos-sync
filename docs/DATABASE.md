# Database

PostgreSQL. Uang disimpan sebagai `bigint` rupiah (tanpa desimal). Status disimpan sebagai string yang
dipetakan ke PHP Enum (`app/Enums`).

## Tabel bisnis kos

| Tabel | Isi | Catatan |
|---|---|---|
| `facilities` | Master fasilitas (nama, ikon, `scope`: room/shared/both) | `name` unik |
| `properties` | Kos (nama, slug, peruntukan, alamat, kota, WA khusus, terbit) | `slug` unik; index `is_published`, `city` |
| `facility_property` | Fasilitas bersama per kos | PK gabungan, cascade |
| `room_types` | Tipe kamar per kos: harga/bulan, deposit, ukuran, kapasitas | unik (`property_id`,`name`) |
| `facility_room_type` | Fasilitas di dalam kamar per tipe | PK gabungan, cascade |
| `rooms` | Unit kamar (kode, lantai, status, harga khusus) | unik (`property_id`,`code`); index (`room_type_id`,`status`) |
| `images` | Galeri polimorfik (`imageable` = `property` / `room_type`) | urutan terkecil = sampul |
| `bookings` | Pengajuan sewa + snapshot harga + status + jejak waktu | `code` unik; FK **restrict** agar riwayat tidak hilang |
| `payments` | Konfirmasi bayar (awal atau tagihan), bukti di disk privat | `invoice_id` null = pembayaran awal |
| `invoices` | Tagihan bulanan + jejak pengingat | unik (`booking_id`,`period_start`); index (`status`,`due_date`) |

## Tabel sistem

`users` (UUID), `password_reset_tokens`, `sessions`, `cache`, `jobs`, `failed_jobs`, `settings` (key-value),
tabel Spatie Permission (`roles`, `permissions`, `model_has_*`, `role_has_permissions`), `activity_log`, `bans`.

## ERD

```mermaid
erDiagram
    properties ||--o{ room_types : memiliki
    properties ||--o{ rooms : memiliki
    room_types ||--o{ rooms : "spesifikasi"
    properties }o--o{ facilities : "facility_property"
    room_types }o--o{ facilities : "facility_room_type"
    properties ||--o{ images : "imageable"
    room_types ||--o{ images : "imageable"
    rooms ||--o{ bookings : dipesan
    properties ||--o{ bookings : ""
    room_types ||--o{ bookings : ""
    bookings ||--o{ payments : dibayar
    bookings ||--o{ invoices : ditagih
    invoices ||--o{ payments : "bukti tagihan"
    users ||--o{ payments : "reviewed_by"

    properties { bigint id PK
        string slug UK
        string gender_type
        bool is_published }
    room_types { bigint id PK
        bigint property_id FK
        bigint price_monthly
        bigint deposit }
    rooms { bigint id PK
        bigint room_type_id FK
        string code
        string status }
    bookings { bigint id PK
        string code UK
        bigint room_id FK
        string status
        date start_date
        int duration_months
        bigint total_amount }
    payments { bigint id PK
        bigint booking_id FK
        bigint invoice_id FK
        string status
        string proof_path }
    invoices { bigint id PK
        string number UK
        bigint booking_id FK
        date due_date
        bigint amount
        string status
        int reminder_count }
```

## Status

| Enum | Nilai |
|---|---|
| `RoomStatus` | available, reserved, occupied, maintenance |
| `BookingStatus` | pending, awaiting_payment, payment_review, active, completed, rejected, cancelled, expired |
| `PaymentStatus` | pending, verified, rejected |
| `InvoiceStatus` | unpaid, payment_review, paid, cancelled (status "terlambat" diturunkan dari `due_date`) |

## Seeder

`DatabaseSeeder` → `RolePermissionSeeder`, `SuperAdminSeeder`, `FacilitySeeder`; di `APP_ENV=local` juga
`KosDemoSeeder` (Kos Melati & Kos Kenanga) dan `DemoBookingSeeder` (contoh pemesanan & tagihan).
