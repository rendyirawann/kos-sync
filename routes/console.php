<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Lepas kamar dari pesanan yang tidak dibayar sampai batas waktu.
Schedule::command('bookings:expire')->everyFifteenMinutes()->withoutOverlapping();

// Tagihan bulanan & pengingat jatuh tempo otomatis (pagi hari, WIB).
Schedule::command('billing:run')->dailyAt('08:00')->timezone('Asia/Jakarta')->withoutOverlapping();

// Bersihkan token aplikasi mobile yang sudah kedaluwarsa.
Schedule::command('sanctum:prune-expired --hours=24')->daily();
