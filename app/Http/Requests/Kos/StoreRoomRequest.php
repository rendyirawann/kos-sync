<?php

namespace App\Http\Requests\Kos;

use App\Enums\RoomStatus;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi tambah unit kamar. Kos diturunkan dari tipe kamar yang dipilih.
 */
class StoreRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Room::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $type = RoomType::query()->find((int) $this->input('room_type_id'));

        $this->merge([
            'property_id' => $type?->property_id,
            'price_override' => preg_replace('/\D+/', '', (string) $this->input('price_override')) ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'room_type_id' => ['required', 'integer', Rule::exists('room_types', 'id')],
            'property_id' => ['required', 'integer'],
            'code' => [
                'required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-\.\s]+$/',
                Rule::unique('rooms', 'code')->where('property_id', (int) $this->input('property_id'))->ignore($this->route('room')),
            ],
            'floor' => ['nullable', 'string', 'max:10'],
            'status' => ['required', Rule::enum(RoomStatus::class)],
            'price_override' => ['nullable', 'integer', 'min:10000', 'max:1000000000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'room_type_id' => 'tipe kamar',
            'property_id' => 'kos',
            'code' => 'nomor/kode kamar',
            'floor' => 'lantai',
            'status' => 'status',
            'price_override' => 'harga khusus',
            'notes' => 'catatan',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.unique' => 'Kode kamar ini sudah dipakai di kos yang sama.',
            'code.regex' => 'Kode kamar hanya boleh huruf, angka, spasi, titik, atau tanda hubung.',
        ];
    }
}
