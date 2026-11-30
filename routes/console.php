<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Lepas kamar dari pesanan yang tidak dibayar sampai batas waktu.
Schedule::command('bookings:expire')->everyFifteenMinutes()->withoutOverlapping();
