---
name: laravel-feature
description: Gunakan saat membuat modul atau CRUD baru di Kos Sync secara end-to-end (migration, model, enum, factory, seeder, FormRequest, Policy, Service, controller, route, view panel Kelola Kos atau halaman publik, menu, test, dokumentasi). Contoh pemicu - "tambah fitur keluhan penghuni", "buat CRUD pengumuman".
---

# Membuat fitur baru (end-to-end)

Tujuan: fitur baru konsisten dengan modul kos yang sudah ada (contoh acuan: tagihan bulanan — `Invoice`).

## Langkah

1. **Migration** `database/migrations/YYYY_MM_DD_HHMMSS_create_<tabel>_table.php`
   - FK eksplisit: `constrained()->cascadeOnDelete()` untuk data turunan, `restrictOnDelete()` bila riwayat transaksi harus tetap ada (lihat `create_bookings_table`).
   - Index untuk kolom filter (`status`, tanggal), unique untuk kunci bisnis. Uang = `unsignedBigInteger` rupiah.
2. **Enum** status di `app/Enums/<Nama>Status.php` dengan `label()` dan `color()` (contoh `BookingStatus`).
3. **Model** `app/Models/<Nama>.php`: `$fillable` eksplisit, `casts()` (enum, date), relasi bertipe (`@return BelongsTo<X, $this>`), local scope, PHPDoc `@property`.
4. **Factory** `database/factories/<Nama>Factory.php` (pola `BookingFactory`) + seeder bila perlu master data.
5. **FormRequest** `app/Http/Requests/Kos/Store<Nama>Request.php` (+ `Update…` extends Store): `authorize()` via policy, `rules()`, `attributes()` & `messages()` Bahasa Indonesia, `prepareForValidation()` untuk normalisasi (mis. "1.500.000" → 1500000 seperti `StoreRoomTypeRequest`).
6. **Policy** `app/Policies/<Nama>Policy.php` — pakai trait `ManagesKos` atau cek permission seperti `BookingPolicy`. Permission baru tambahkan di `RolePermissionSeeder`.
7. **Service** `app/Services/<Nama>Service.php` — logika bisnis, `DB::transaction()`, lempar `BookingStateException` untuk aksi tidak valid, catat `ActivityRecorder::created/updated/deleted`.
8. **Controller** `app/Http/Controllers/Backend/Kos/<Nama>Controller.php` — tipis; `Gate::authorize()` untuk aksi tanpa FormRequest; tangkap `BookingStateException` → `back()->with('error', …)`.
9. **Route** di `routes/web.php` dalam grup `auth`: `Route::resource('/admin/<url-kebab>', …)->middlewareFor(['store','update','destroy'], 'throttle:write')` dan bungkus `can:<permission>`.
10. **View** `resources/views/owner/<folder>/{index,form}.blade.php` extends `owner.layout` dengan `@section('title'|'eyebrow'|'heading'|'actions'|'content')`. Pakai `x-owner.field`, `x-owner.badge`, kelas `card`, `btn-primary`, `form-input`.
11. **Menu**: tambahkan entri di array `$nav` pada `resources/views/owner/layout.blade.php` (ikon Lucide; daftarkan ikon baru di `resources/js/frontend.js`).
12. **Halaman publik** (bila ada): ikuti skill `seo-page`.
13. **Test** `tests/Feature/<Nama>Test.php` — halaman 200, CRUD, otorisasi (guest 302, user tanpa izin 403), aturan bisnis.
14. **Docs**: perbarui `docs/DATABASE.md` (tabel + ERD), `docs/ARCHITECTURE.md` (modul), `docs/CHANGELOG.md`.

## Contoh ringkas (pola project)

```php
// Controller
public function store(StoreFooRequest $request): RedirectResponse
{
    $foo = $this->service->save(new Foo, $request->validated());

    return redirect()->route('foos.index')->with('success', 'Data "'.$foo->name.'" disimpan.');
}
```

## Checklist sebelum selesai

- [ ] `php artisan migrate` & `migrate:rollback` berjalan
- [ ] `./vendor/bin/pint`, `./vendor/bin/phpstan analyse` (0 error), `php artisan test` lulus
- [ ] `npm run build` bila menambah kelas Tailwind/ikon; halaman dibuka di browser tanpa error console
- [ ] Route baru terproteksi `auth` + `can:*`; form punya `@csrf`
- [ ] Docs & CHANGELOG diperbarui

## Kesalahan yang harus dihindari

- Logika bisnis di controller/Blade; query di Blade (memicu lazy loading exception).
- String status ajaib alih-alih enum.
- Lupa `throttle:write` atau `can:*` pada route tulis.
- Nama kelas Tailwind dirangkai dinamis (`'bg-'.$warna`) — tidak ikut terbuild.
