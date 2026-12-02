---
name: validation-and-errors
description: Gunakan saat membuat/ubah form, FormRequest, pesan validasi Bahasa Indonesia, tampilan error per field, respon JSON 422, atau halaman error (4xx/5xx) di Kos Sync.
---

# Validasi & penanganan error

## FormRequest

Pola: `app/Http/Requests/Public/StoreBookingRequest.php`
```php
public function authorize(): bool { return $this->user()?->can('create', Room::class) ?? false; }

protected function prepareForValidation(): void
{
    $this->merge(['amount' => preg_replace('/\D+/', '', (string) $this->input('amount')) ?: null]);
}

public function rules(): array
{
    return [
        'customer_phone' => ['required', 'string', 'regex:/^(\+?62|0)8[0-9\s\-]{7,14}$/'],
        'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')->where('property_id', $property->getKey())],
    ];
}

public function attributes(): array { return ['customer_phone' => 'nomor WhatsApp']; }
public function messages(): array { return ['customer_phone.regex' => 'Nomor WhatsApp harus nomor seluler Indonesia…']; }
```
Pesan umum ada di `lang/id/validation.php` (atribut umum di bagian `attributes`).

## Form web

- Ringkasan di atas form (`$errors->any()`) — layout `owner.layout` sudah menampilkannya otomatis.
- Per field: komponen `x-owner.field` sudah memberi `is-invalid` + `@error`. Manual:
```blade
<input name="code" value="{{ old('code') }}" @class(['form-input', 'is-invalid' => $errors->has('code')]) />
@error('code') <p class="form-error">{{ $message }}</p> @enderror
```
- Selalu `old()` agar input tidak hilang; jangan isi ulang field password.

## JSON / AJAX

`bootstrap/app.php` mengubah semua exception untuk request JSON / `api/*` menjadi:
```json
{ "status": "error", "message": "Data yang dikirim tidak valid.", "errors": { "field": ["…"] } }
```
Kode: 401, 403 (dicatat ke log `security`), 404, 419, 422, 429 (+ `Retry-After`), 5xx (pesan generik).
Frontend menampilkan `errors[field][0]` per field.

## Halaman error

- Layout mandiri `resources/views/errors/layout.blade.php` (CSS inline, tanpa DB/session/Vite).
- 14 view: 400, 401, 403, 404, 405, 408, 413, 419, 422, 429, 500, 502, 503, 504.
- 4xx menampilkan pesan dari `abort(403, 'Pesan …')` lewat `App\Support\ErrorMessage::for()` (pesan Inggris bawaan framework diganti); 5xx tidak pernah menampilkan detail.
- Link signed yang kedaluwarsa → 403 dengan arahan ke "Cek Pesanan".

## Aksi tidak valid secara bisnis

Lempar `App\Exceptions\BookingStateException('Pesan ramah')` di service; controller menangkap → `back()->with('error', $e->getMessage())`; layout menampilkan toast.

## Checklist

- [ ] Semua input lewat FormRequest/`validate()`
- [ ] `attributes()` Bahasa Indonesia untuk field baru
- [ ] Test: web redirect + `assertSessionHasErrors([...])`, JSON `assertStatus(422)->assertJsonStructure(['status','message','errors'])`

## Hindari

- `$request->all()` ke model; validasi di controller untuk form kompleks.
- Menampilkan `$exception->getMessage()` untuk 5xx.
