<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi form "Cek Pesanan": kode pesanan + nomor WhatsApp yang dipakai saat mengajukan.
 */
class LookupBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['code' => mb_strtoupper(trim((string) $this->input('code')))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:24', 'regex:/^KS-\d{6}-[A-Z0-9]{5}$/'],
            'phone' => ['required', 'string', 'regex:/^(\+?62|0)8[0-9\s\-]{7,14}$/'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['code' => 'kode pesanan', 'phone' => 'nomor WhatsApp'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.regex' => 'Format kode pesanan tidak dikenali, contoh: KS-261130-AB2CD.',
            'phone.regex' => 'Nomor WhatsApp harus nomor seluler Indonesia, contoh 081234567890.',
        ];
    }
}
