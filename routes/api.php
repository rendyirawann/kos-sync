<?php

use App\Http\Controllers\Api\V1\AppConfigController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\Owner;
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
| Pemilik kos login dengan token Sanctum (ability "owner") → /api/v1/owner/*.
| Daftar endpoint: php artisan route:list --path=api · klien: mobile/README.md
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

    // ── Pemilik kos (token Sanctum) ──
    Route::post('/auth/login', [Owner\AuthController::class, 'login'])->middleware('throttle:login')->name('auth.login');

    Route::middleware(['auth:sanctum', 'abilities:'.Owner\AuthController::ABILITY, 'api.active'])->group(function () {
        Route::get('/auth/me', [Owner\AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [Owner\AuthController::class, 'logout'])->name('auth.logout');

        Route::middleware('can:owner.access')->prefix('owner')->name('owner.')->group(function () {
            Route::get('/dashboard', Owner\DashboardController::class)->name('dashboard');
            Route::get('/bookings', [Owner\BookingController::class, 'index'])->name('bookings.index');
            Route::get('/bookings/{booking:code}', [Owner\BookingController::class, 'show'])->name('bookings.show');
            Route::get('/payments/{payment}/proof', [Owner\BookingController::class, 'proof'])->name('payments.proof');
            Route::get('/invoices', [Owner\InvoiceController::class, 'index'])->name('invoices.index');

            Route::middleware('throttle:write')->group(function () {
                Route::post('/bookings/{booking:code}/confirm', [Owner\BookingController::class, 'confirm'])->name('bookings.confirm');
                Route::post('/bookings/{booking:code}/reject', [Owner\BookingController::class, 'reject'])->name('bookings.reject');
                Route::post('/bookings/{booking:code}/cancel', [Owner\BookingController::class, 'cancel'])->name('bookings.cancel');
                Route::post('/bookings/{booking:code}/complete', [Owner\BookingController::class, 'complete'])->name('bookings.complete');
                // scopeBindings: bukti bayar wajib milik pesanan di URL.
                Route::scopeBindings()->group(function () {
                    Route::post('/bookings/{booking:code}/payments/{payment}/verify', [Owner\BookingController::class, 'verifyPayment'])->name('bookings.payments.verify');
                    Route::post('/bookings/{booking:code}/payments/{payment}/reject', [Owner\BookingController::class, 'rejectPayment'])->name('bookings.payments.reject');
                });
                Route::post('/invoices/{invoice:number}/mark-paid', [Owner\InvoiceController::class, 'markPaid'])->name('invoices.mark-paid');
                Route::post('/invoices/{invoice:number}/remind', [Owner\InvoiceController::class, 'remind'])->name('invoices.remind');
            });
        });
    });
});
