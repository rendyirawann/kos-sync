<?php

namespace App\Http\Requests\Kos;

use App\Enums\PropertyGender;
use App\Models\Property;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi tambah kos.
 */
class StorePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Property::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_published' => $this->boolean('is_published'),
            'sort_order' => (int) $this->input('sort_order', 0),
            'slug' => $this->filled('slug') ? \Illuminate\Support\Str::slug((string) $this->input('slug')) : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $maxKb = (int) config('kos.image_max_kb');

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'alpha_dash', Rule::unique('properties', 'slug')->ignore($this->route('property'))],
            'gender_type' => ['required', Rule::enum(PropertyGender::class)],
            'tagline' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'rules' => ['nullable', 'string', 'max:5000'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:80'],
            'district' => ['nullable', 'string', 'max:80'],
            'maps_url' => ['nullable', 'url:http,https', 'max:500'],
            'whatsapp' => ['nullable', 'string', 'regex:/^(\+?62|0)8[0-9\s\-]{7,14}$/'],
            'is_published' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', Rule::exists('facilities', 'id')],
            'photos' => ['nullable', 'array', 'max:' . config('kos.image_max_files')],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:' . $maxKb, 'dimensions:min_width=200,min_height=200'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nama kos',
            'slug' => 'slug URL',
            'gender_type' => 'peruntukan',
            'tagline' => 'tagline',
            'description' => 'deskripsi',
            'rules' => 'peraturan kos',
            'address' => 'alamat',
            'city' => 'kota',
            'district' => 'kecamatan',
            'maps_url' => 'link Google Maps',
            'whatsapp' => 'nomor WhatsApp',
            'facilities.*' => 'fasilitas',
            'photos' => 'foto',
            'photos.*' => 'foto',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'whatsapp.regex' => 'Nomor WhatsApp harus nomor seluler Indonesia, contoh 081234567890.',
        ];
    }
}
