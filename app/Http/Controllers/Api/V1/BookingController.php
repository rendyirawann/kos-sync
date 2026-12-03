<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BookingStateException;
use App\Http\Requests\Api\CustomerPaymentRequest;
use App\Http\Requests\Public\LookupBookingRequest;
use App\Http\Requests\Public\StoreBookingRequest;
use App\Http\Resources\V1\BookingResource;
use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

/**
 * Pengajuan sewa, cek status, dan konfirmasi pembayaran dari aplikasi.
 *
 * Penyewa tidak punya akun: akses pesanan memakai pasangan kode pesanan +
 * nomor WhatsApp (dibatasi throttle:booking agar tidak bisa ditebak massal).
 */
class BookingController extends ApiController
{
    public function __construct(private readonly BookingService $service) {}

    #[OA\Post(
        path: '/properties/{property}/bookings',
        operationId: 'createBooking',
        summary: 'Ajukan sewa kamar',
        description: 'Tanpa akun. Simpan kode pesanan dari respons untuk cek status & kirim bukti bayar.',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['room_id', 'customer_name', 'customer_phone', 'customer_email', 'start_date', 'duration_months', 'agree'], properties: [new OA\Property(property: 'room_id', type: 'integer', description: 'ID dari room_types[].available_rooms[] pada detail kos', example: 12), new OA\Property(property: 'customer_name', type: 'string', example: 'Siti Aminah'), new OA\Property(property: 'customer_phone', type: 'string', example: '081234567890'), new OA\Property(property: 'customer_email', type: 'string', format: 'email', example: 'siti@example.test'), new OA\Property(property: 'customer_gender', type: 'string', enum: ['pria', 'wanita'], nullable: true), new OA\Property(property: 'customer_occupation', type: 'string', example: 'Mahasiswa', nullable: true), new OA\Property(property: 'start_date', type: 'string', format: 'date', example: '2027-01-01'), new OA\Property(property: 'duration_months', type: 'integer', example: 6), new OA\Property(property: 'notes', type: 'string', nullable: true), new OA\Property(property: 'agree', type: 'boolean', description: 'Wajib true: setuju peraturan kos', example: true)])),
        tags: ['Penyewa'],
        parameters: [new OA\PathParameter(name: 'property', description: 'Slug kos', required: true, schema: new OA\Schema(type: 'string'), example: 'kos-melati')],
        responses: [
            new OA\Response(response: 201, description: 'Pengajuan terkirim', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Booking')])])),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        ],
    )]
    public function store(StoreBookingRequest $request, Property $property): JsonResponse
    {
        abort_unless($property->is_published, 404, 'Kos tidak ditemukan.');

        $room = Room::query()->where('property_id', $property->getKey())->findOrFail($request->integer('room_id'));
        $booking = $this->service->submit($room, $request->safe()->except(['room_id', 'agree', 'cf-turnstile-response']), $request->ip());

        return $this->ok(
            new BookingResource($this->withRelations($booking)),
            'Pengajuan sewa terkirim. Simpan kode pesanan Anda: '.$booking->code,
            201,
        );
    }

    #[OA\Post(
        path: '/bookings/lookup',
        operationId: 'lookupBooking',
        summary: 'Cek status pesanan',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['code', 'phone'], properties: [new OA\Property(property: 'code', type: 'string', example: 'KS-261201-AB12C'), new OA\Property(property: 'phone', type: 'string', example: '081234567890')])),
        tags: ['Penyewa'],
        responses: [
            new OA\Response(response: 200, description: 'Pesanan ditemukan', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Booking')])])),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        ],
    )]
    public function lookup(LookupBookingRequest $request): JsonResponse
    {
        $booking = $this->bookingForCustomer($request->validated('code'), $request->validated('phone'));

        return $this->ok(new BookingResource($this->withRelations($booking)));
    }

    /**
     * @throws ValidationException
     */
    #[OA\Post(
        path: '/bookings/{code}/payments',
        operationId: 'submitBookingPayment',
        summary: 'Kirim bukti pembayaran awal',
        description: 'Hanya bila accepts_payment = true. Pemilik akan memverifikasi.',
        requestBody: new OA\RequestBody(required: true, content: new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(required: ['phone', 'payer_name', 'payment_method', 'amount', 'transferred_at'], properties: [new OA\Property(property: 'phone', type: 'string', description: 'Nomor WA yang dipakai saat mengajukan sewa', example: '081234567890'), new OA\Property(property: 'payer_name', type: 'string', example: 'Siti Aminah'), new OA\Property(property: 'payment_method', type: 'string', description: 'Salah satu dari GET /config → payment_methods', example: 'Transfer Bank'), new OA\Property(property: 'amount', type: 'integer', example: 950000), new OA\Property(property: 'transferred_at', type: 'string', format: 'date', description: 'Maks. 30 hari ke belakang', example: '2026-12-03'), new OA\Property(property: 'proof', type: 'string', format: 'binary', description: 'jpg/jpeg/png/webp/pdf; wajib kecuali metode Tunai'), new OA\Property(property: 'notes', type: 'string', nullable: true)]))),
        tags: ['Penyewa'],
        parameters: [new OA\PathParameter(name: 'code', description: 'Kode pesanan', required: true, schema: new OA\Schema(type: 'string'), example: 'KS-261201-AB12C')],
        responses: [
            new OA\Response(response: 201, description: 'Bukti terkirim', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Booking')])])),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        ],
    )]
    public function storePayment(CustomerPaymentRequest $request, string $code): JsonResponse
    {
        $booking = $this->bookingForCustomer($code, (string) $request->validated('phone'));

        try {
            $this->service->submitPayment($booking, $request->safe()->except(['proof', 'phone']), $request->file('proof'));
        } catch (BookingStateException $e) {
            throw ValidationException::withMessages(['payment' => $e->getMessage()]);
        }

        return $this->ok(
            new BookingResource($this->withRelations($booking->refresh())),
            'Konfirmasi pembayaran terkirim. Pemilik kos akan memverifikasi.',
            201,
        );
    }

    private function withRelations(Booking $booking): Booking
    {
        return $booking->load(['property', 'room', 'roomType', 'latestPayment', 'invoices']);
    }
}
