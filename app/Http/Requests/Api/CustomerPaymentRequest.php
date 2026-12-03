<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Public\StorePaymentRequest;

/**
 * Konfirmasi pembayaran dari aplikasi: aturan sama dengan form web,
 * ditambah nomor WhatsApp penyewa sebagai bukti kepemilikan pesanan.
 */
class CustomerPaymentRequest extends StorePaymentRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return parent::rules() + [
            'phone' => ['required', 'string', 'regex:/^(\+?62|0)8[0-9\s\-]{7,14}$/'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return parent::attributes() + ['phone' => 'nomor WhatsApp'];
    }
}
