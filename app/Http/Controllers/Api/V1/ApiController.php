<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Support\WhatsApp;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Dasar controller API v1: envelope sukses yang seragam
 * `{ success, message, data, meta? }`. Error memakai format global
 * `{ status, message, errors? }` dari bootstrap/app.php.
 */
abstract class ApiController extends Controller
{
    /**
     * @param  array<string, mixed>|null  $meta
     */
    protected function ok(mixed $data = null, string $message = 'OK', int $status = 200, ?array $meta = null): JsonResponse
    {
        return response()->json(array_filter([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => $meta,
        ], fn ($value) => $value !== null), $status);
    }

    /**
     * Cari pesanan milik penyewa berdasarkan kode + nomor WhatsApp yang dipakai saat mengajukan.
     * Pesan error generik agar tidak membocorkan mana yang salah.
     *
     * @throws ValidationException
     */
    protected function bookingForCustomer(string $code, string $phone): Booking
    {
        $booking = Booking::query()
            ->where('code', mb_strtoupper(trim($code)))
            ->where('customer_phone', WhatsApp::normalize($phone))
            ->first();

        if ($booking === null) {
            throw ValidationException::withMessages([
                'code' => 'Pesanan tidak ditemukan. Periksa kembali kode pesanan dan nomor WhatsApp Anda.',
            ]);
        }

        return $booking;
    }
}
