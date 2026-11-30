<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi form konfirmasi pembayaran dari penyewa.
 * Akses dijaga oleh signed URL (middleware "signed") di route.
 */
class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'amount' => preg_replace('/\D+/', '', (string) $this->input('amount')) ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'payer_name' => ['required', 'string', 'min:3', 'max:120'],
            'payment_method' => ['required', 'string', Rule::in(config('kos.payment_methods'))],
            'amount' => ['required', 'integer', 'min:1000', 'max:1000000000'],
            'transferred_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:' . now()->subDays(30)->toDateString()],
            // Bukti wajib kecuali bayar tunai langsung ke pemilik.
            'proof' => [
                Rule::requiredIf(fn () => $this->input('payment_method') !== 'Tunai'),
                'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:' . (int) config('kos.proof_max_kb'),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'payer_name' => 'nama pengirim',
            'payment_method' => 'metode pembayaran',
            'amount' => 'jumlah dibayar',
            'transferred_at' => 'tanggal pembayaran',
            'proof' => 'bukti pembayaran',
            'notes' => 'catatan',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'proof.required' => 'Unggah bukti transfer (foto/screenshot atau PDF).',
            'transferred_at.before_or_equal' => 'Tanggal pembayaran tidak boleh di masa depan.',
        ];
    }
}
