---
name: code-standards
description: Gunakan saat menulis atau mereview kode PHP/Blade/JS di Kos Sync untuk memastikan konvensi penamaan, arsitektur berlapis, format Pint, Larastan level 5, PHPDoc Bahasa Indonesia, dan Conventional Commits. Pakai juga saat refactor kecil.
---

# Standar kode Kos Sync

## Arsitektur

| Lapisan | Aturan | Contoh |
|---|---|---|
| Controller | Tipis: terima request → service → response | `Backend/Kos/BookingController::confirm()` |
| FormRequest | Validasi + `authorize()` + pesan ID | `Requests/Kos/StoreRoomRequest` |
| Service | Logika bisnis, transaksi, lock | `Services/BookingService` |
| Policy/Gate | Otorisasi terpusat, bukan if-else di Blade | `Policies/Concerns/ManagesKos` |
| Enum | Status + label | `Enums/RoomStatus` |
| Blade | Tampilan saja; UI berulang → komponen | `components/owner/field.blade.php` |

## Penamaan

- Model `Invoice`, tabel `invoices`, pivot alfabetis `facility_property`.
- Controller `InvoiceController`, request `StoreInvoiceRequest`/`UpdateInvoiceRequest`.
- URL kebab-case `/admin/room-types`, nama route `room-types.index`, view folder snake `owner/room_types`.
- Variabel camelCase, kolom snake_case, boolean `is_published` / `has_*`.

## PHP modern

- Type hint semua parameter & return; `private readonly` + constructor promotion; `match`; early return.
- Method pendek, satu tugas. Konstanta/konfigurasi di `config/`, bukan hardcode.

```php
// ✅ Benar
public function __construct(private readonly BillingService $billing) {}

public function remind(Invoice $invoice): RedirectResponse
{
    Gate::authorize('booking.manage');

    if (! $invoice->status->isOpen()) {
        return back()->with('error', 'Tagihan ini sudah tidak perlu diingatkan.');
    }
    // ...
}

// ❌ Salah: logika & query di controller, status string
if ($invoice->status == 'unpaid') { Mail::to(...)->send(...); }
```

## PHPDoc (Bahasa Indonesia)

```php
/**
 * Buat tagihan untuk satu pesanan aktif (aman dijalankan berulang).
 *
 * @param  array{count?: int|null, prefix?: string|null}  $generate
 * @return int jumlah tagihan baru
 *
 * @throws BookingStateException
 */
```
Komentar menjelaskan **mengapa**, bukan mengulang kode.

## Alat

```bash
./vendor/bin/pint            # format (pint.json preset laravel)
./vendor/bin/phpstan analyse # level 5, wajib 0 error, tanpa baseline
npm run lint && npm run format:check
```
Format besar-besaran → commit terpisah `style: apply pint`.

## Commit

Conventional Commits: `feat:`, `fix:`, `refactor:`, `docs:`, `style:`, `test:`, `chore:`; badan commit menjelaskan alasan.

## Checklist

- [ ] Tidak ada `dd()`, `dump()`, `console.log` tertinggal
- [ ] Tidak ada `env()` di luar `config/`
- [ ] Relasi di-eager load (lazy loading melempar exception di non-production)
- [ ] Pint, PHPStan, test lulus

## Hindari

- Refactor besar kode legacy Metronic tanpa kebutuhan (risiko merusak fitur).
- `$guarded = []`, `Model::unguard()`.
- Menambah `@phpstan-ignore` tanpa alasan yang ditulis.
