<?php

namespace App\Http\Requests\Kos;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi halaman Pengaturan Kos.
 */
class UpdateKosSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('kos.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'whatsapp' => ['required', 'string', 'regex:/^(\+?62|0)8[0-9\s\-]{7,14}$/'],
            'notification_email' => ['required', 'email:rfc', 'max:150'],
            'payment_instructions' => ['required', 'string', 'max:2000'],
            'payment_scheme' => ['required', Rule::in(['first_month', 'full'])],
            'payment_deadline_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'min_duration_months' => ['required', 'integer', 'min:1', 'max:24'],
            'max_duration_months' => ['required', 'integer', 'gte:min_duration_months', 'max:60'],
            'hero_title' => ['required', 'string', 'max:90'],
            'hero_subtitle' => ['required', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'whatsapp' => 'nomor WhatsApp pemilik',
            'notification_email' => 'email notifikasi',
            'payment_instructions' => 'instruksi pembayaran',
            'payment_scheme' => 'skema pembayaran',
            'payment_deadline_hours' => 'batas waktu pembayaran',
            'min_duration_months' => 'durasi sewa minimum',
            'max_duration_months' => 'durasi sewa maksimum',
            'hero_title' => 'judul landing page',
            'hero_subtitle' => 'subjudul landing page',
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
