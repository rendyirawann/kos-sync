<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tandai tagihan lunas manual dari aplikasi (mis. penghuni bayar tunai).
 */
class MarkInvoicePaidRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('booking.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'paid_via' => ['required', 'string', Rule::in(config('kos.payment_methods'))],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['paid_via' => 'metode pembayaran', 'note' => 'catatan'];
    }
}
