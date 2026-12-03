<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Support\WhatsApp;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

/**
 * Dasar controller API v1: envelope sukses yang seragam
 * `{ success, message, data, meta? }`. Error memakai format global
 * `{ status, message, errors? }` dari bootstrap/app.php.
 *
 * Atribut OpenAPI di bawah adalah bagian umum dokumentasi Swagger
 * (/api/documentation); endpoint didokumentasikan di masing-masing controller.
 */
#[OA\Info(
    version: '1.0.0',
    title: 'Kos Sync API',
    description: "API JSON untuk aplikasi mobile Kos Sync.\n\n"
        ."**Penyewa** tidak punya akun: pesanan dibuka dengan kode pesanan + nomor WhatsApp.\n\n"
        .'**Pemilik kos** login lewat `POST /auth/login` memakai akun yang sama dengan panel web '
        ."(butuh izin `owner.access`), lalu klik **Authorize** dan tempel `token` dari respons.\n\n"
        .'Respons sukses: `{success, message, data, meta?}` · error: `{status, message, errors?}`.',
)]
#[OA\Server(url: '/api/v1', description: 'Server ini')]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    description: 'Token dari POST /auth/login — tempel nilainya saja, tanpa kata "Bearer".',
    bearerFormat: 'Sanctum',
    scheme: 'bearer',
)]
#[OA\Tag(name: 'Publik', description: 'Konfigurasi aplikasi & daftar kos — tanpa login')]
#[OA\Tag(name: 'Penyewa', description: 'Ajukan sewa, cek pesanan, kirim bukti bayar — kode pesanan + nomor WA')]
#[OA\Tag(name: 'Auth pemilik', description: 'Login/logout pemilik kos (token Sanctum)')]
#[OA\Tag(name: 'Pemilik', description: 'Kelola pesanan & tagihan — wajib token')]
#[OA\Schema(
    schema: 'Envelope',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'OK'),
    ],
)]
#[OA\Schema(
    schema: 'Error',
    properties: [
        new OA\Property(property: 'status', type: 'string', example: 'error'),
        new OA\Property(property: 'message', type: 'string', example: 'Data yang dikirim tidak valid.'),
        new OA\Property(
            property: 'errors',
            description: 'Hanya pada 422: pesan per field.',
            type: 'object',
            example: ['customer_phone' => ['Format nomor WhatsApp tidak valid.']],
            additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')),
        ),
    ],
)]
#[OA\Schema(
    schema: 'PageMeta',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer', example: 1),
        new OA\Property(property: 'last_page', type: 'integer', example: 1),
        new OA\Property(property: 'total', type: 'integer', example: 12),
        new OA\Property(property: 'counts', description: 'Jumlah per status', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'integer')),
    ],
)]
#[OA\Response(response: 'ValidationError', description: 'Validasi gagal atau aksi tidak bisa dilakukan', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
#[OA\Response(response: 'Unauthenticated', description: 'Token tidak ada, salah, atau kedaluwarsa', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
#[OA\Response(response: 'Forbidden', description: 'Akun tidak punya izin / dibekukan', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
#[OA\Response(response: 'NotFound', description: 'Data tidak ditemukan', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
#[OA\Response(response: 'TooManyRequests', description: 'Terlalu banyak percobaan — tunggu sebentar', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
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
