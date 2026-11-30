<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

/**
 * Otorisasi pengelolaan pemesanan & verifikasi pembayaran
 * (permission "booking.manage"; Superadmin lolos lewat Gate::before).
 */
class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('booking.manage');
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->can('booking.manage');
    }

    /** Konfirmasi, tolak, batalkan, selesaikan, verifikasi pembayaran. */
    public function update(User $user, Booking $booking): bool
    {
        return $user->can('booking.manage');
    }
}
