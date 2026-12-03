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

/**
 * Pengajuan sewa, cek status, dan konfirmasi pembayaran dari aplikasi.
 *
 * Penyewa tidak punya akun: akses pesanan memakai pasangan kode pesanan +
 * nomor WhatsApp (dibatasi throttle:booking agar tidak bisa ditebak massal).
 */
class BookingController extends ApiController
{
    public function __construct(private readonly BookingService $service) {}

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

    public function lookup(LookupBookingRequest $request): JsonResponse
    {
        $booking = $this->bookingForCustomer($request->validated('code'), $request->validated('phone'));

        return $this->ok(new BookingResource($this->withRelations($booking)));
    }

    /**
     * @throws ValidationException
     */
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
