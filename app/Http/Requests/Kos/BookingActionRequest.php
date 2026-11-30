<?php

namespace App\Http\Requests\Kos;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi aksi admin atas pesanan (konfirmasi/tolak/batal/verifikasi) yang
 * membawa catatan opsional. Catatan wajib untuk penolakan pembayaran.
 */
class BookingActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('booking')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $required = $this->routeIs('bookings.payments.reject') ? 'required' : 'nullable';

        return [
            'note' => [$required, 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['note' => 'catatan'];
    }
}
