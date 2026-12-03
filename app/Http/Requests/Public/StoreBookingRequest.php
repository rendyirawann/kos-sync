<?php

namespace App\Http\Requests\Public;

use App\Models\Property;
use App\Rules\Turnstile;
use App\Support\KosSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi form pengajuan sewa dari calon penyewa (halaman publik).
 */
class StoreBookingRequest extends FormRequest
{
    /** Form publik: siapa pun boleh mengajukan sewa. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'customer_name' => trim((string) $this->input('customer_name')),
            'customer_email' => mb_strtolower(trim((string) $this->input('customer_email'))),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Property $property */
        $property = $this->route('property');

        return [
            'room_id' => [
                'required', 'integer',
                // Kamar wajib milik kos di URL ini — mencegah memesan kamar kos lain lewat manipulasi ID.
                Rule::exists('rooms', 'id')->where('property_id', $property->getKey()),
            ],
            'customer_name' => ['required', 'string', 'min:3', 'max:120', 'regex:/^[\pL\s\.\'\-]+$/u'],
            'customer_phone' => ['required', 'string', 'regex:/^(\+?62|0)8[0-9\s\-]{7,14}$/'],
            'customer_email' => ['required', 'email:rfc', 'max:150'],
            'customer_gender' => ['nullable', Rule::in(['pria', 'wanita'])],
            'customer_occupation' => ['nullable', 'string', 'max:100'],
            'start_date' => [
                'required', 'date_format:Y-m-d', 'after_or_equal:today',
                'before_or_equal:'.now()->addDays((int) config('kos.max_start_days_ahead'))->toDateString(),
            ],
            'duration_months' => [
                'required', 'integer',
                'min:'.(int) KosSettings::get('min_duration_months'),
                'max:'.(int) KosSettings::get('max_duration_months'),
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
            'agree' => ['accepted'],
            // Turnstile hanya untuk form web; aplikasi mobile dilindungi throttle:booking.
            'cf-turnstile-response' => $this->is('api/*') ? ['nullable'] : [new Turnstile],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'room_id' => 'kamar',
            'customer_name' => 'nama lengkap',
            'customer_phone' => 'nomor WhatsApp',
            'customer_email' => 'email',
            'customer_gender' => 'jenis kelamin',
            'customer_occupation' => 'pekerjaan',
            'start_date' => 'tanggal mulai sewa',
            'duration_months' => 'lama sewa',
            'notes' => 'catatan',
            'agree' => 'persetujuan',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'room_id.exists' => 'Kamar yang dipilih tidak ditemukan di kos ini.',
            'customer_name.regex' => 'Nama hanya boleh berisi huruf, spasi, titik, apostrof, atau tanda hubung.',
            'customer_phone.regex' => 'Nomor WhatsApp harus nomor seluler Indonesia yang aktif, contoh 081234567890.',
            'start_date.after_or_equal' => 'Tanggal mulai sewa tidak boleh sebelum hari ini.',
            'start_date.before_or_equal' => 'Tanggal mulai sewa maksimal '.(int) config('kos.max_start_days_ahead').' hari dari sekarang.',
            'agree.accepted' => 'Anda perlu menyetujui peraturan kos dan kebijakan data sebelum mengajukan sewa.',
        ];
    }
}
