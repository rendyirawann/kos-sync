<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Kos\BookingActionRequest;

/**
 * Aksi pemilik atas pesanan dari aplikasi mobile. Otorisasi sama dengan panel
 * web (policy `update` pesanan); catatan wajib saat menolak bukti bayar.
 */
class OwnerBookingActionRequest extends BookingActionRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $required = $this->routeIs('api.v1.owner.bookings.payments.reject') ? 'required' : 'nullable';

        return [
            'note' => [$required, 'string', 'max:255'],
        ];
    }
}
