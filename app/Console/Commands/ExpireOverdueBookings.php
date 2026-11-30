<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

/**
 * Menutup pesanan yang melewati batas waktu pembayaran dan melepas kamarnya.
 * Dijadwalkan tiap 15 menit di routes/console.php.
 */
class ExpireOverdueBookings extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Tandai kedaluwarsa pesanan yang melewati batas pembayaran dan lepaskan kamarnya';

    public function handle(BookingService $service): int
    {
        $count = $service->expireOverdue();

        $this->info($count . ' pesanan ditandai kedaluwarsa.');

        return self::SUCCESS;
    }
}
