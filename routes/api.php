<?php

use App\Http\Controllers\Api\V1\AppConfigController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\PropertyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (aplikasi mobile Kos Sync)
|--------------------------------------------------------------------------
|
| Stateless JSON, prefix /api/v1. Semua dibatasi limiter "api"; aksi penyewa
| (ajukan sewa, cek pesanan, kirim bukti bayar) memakai limiter "booking".
| Penyewa tidak punya akun — akses pesanan memakai kode pesanan + nomor WA.
| Dokumentasi: docs/API.md
|
*/

Route::middleware('throttle:api')->prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/config', AppConfigController::class)->name('config');

    Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');
    Route::get('/properties/{property:slug}', [PropertyController::class, 'show'])->name('properties.show');

    Route::middleware('throttle:booking')->group(function () {
        Route::post('/properties/{property:slug}/bookings', [BookingController::class, 'store'])->name('bookings.store');
        Route::post('/bookings/lookup', [BookingController::class, 'lookup'])->name('bookings.lookup');
        Route::post('/bookings/{code}/payments', [BookingController::class, 'storePayment'])
            ->where('code', 'KS-[0-9]{6}-[A-Z0-9]{5}')
            ->name('bookings.payments.store');
        Route::post('/invoices/{invoice:number}/payments', [InvoiceController::class, 'storePayment'])->name('invoices.payments.store');
    });
});
