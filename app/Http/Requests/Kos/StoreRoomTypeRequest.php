<?php

namespace App\Http\Requests\Kos;

use App\Models\RoomType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi tambah tipe kamar (+ opsi buat unit kamar otomatis).
 */
class StoreRoomTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', RoomType::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        // "1.500.000" → 1500000 supaya admin bebas mengetik dengan titik ribuan.
        foreach (['price_monthly', 'deposit'] as $field) {
            if ($this->has($field)) {
                $this->merge([$field => preg_replace('/\D+/', '', (string) $this->input($field)) ?: null]);
            }
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var RoomType|null $current */
        $current = $this->route('room_type');

        return [
            'property_id' => ['required', 'integer', Rule::exists('properties', 'id')],
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('room_types', 'name')
                    ->where('property_id', (int) $this->input('property_id'))
                    ->ignore($current),
            ],
            'description' => ['nullable', 'string', 'max:3000'],
            'size' => ['nullable', 'string', 'max:30'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10'],
            'price_monthly' => ['required', 'integer', 'min:10000', 'max:1000000000'],
            'deposit' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', Rule::exists('facilities', 'id')],
            'photos' => ['nullable', 'array', 'max:' . config('kos.image_max_files')],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:' . (int) config('kos.image_max_kb'), 'dimensions:min_width=200,min_height=200'],
            'generate_count' => ['nullable', 'integer', 'min:1', 'max:100'],
            'generate_prefix' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9\-\.]*$/'],
            'generate_floor' => ['nullable', 'string', 'max:10'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'property_id' => 'kos',
            'name' => 'nama tipe kamar',
            'description' => 'deskripsi',
            'size' => 'ukuran kamar',
            'capacity' => 'kapasitas',
            'price_monthly' => 'harga sewa per bulan',
            'deposit' => 'deposit',
            'facilities.*' => 'fasilitas',
            'photos' => 'foto',
            'photos.*' => 'foto',
            'generate_count' => 'jumlah kamar',
            'generate_prefix' => 'awalan kode kamar',
            'generate_floor' => 'lantai',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.unique' => 'Nama tipe kamar ini sudah dipakai di kos yang sama.',
            'generate_prefix.regex' => 'Awalan kode kamar hanya boleh huruf, angka, titik, atau tanda hubung.',
        ];
    }
}
