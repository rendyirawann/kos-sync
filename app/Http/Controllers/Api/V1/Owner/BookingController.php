<?php

namespace App\Http\Controllers\Api\V1\Owner;

use App\Enums\BookingStatus;
use App\Exceptions\BookingStateException;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\OwnerBookingActionRequest;
use App\Http\Resources\V1\Owner\OwnerBookingResource;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\BillingService;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Kelola pesanan dari aplikasi: daftar, detail, konfirmasi/tolak/batal/selesai,
 * verifikasi bukti bayar. Logika status sepenuhnya di BookingService/BillingService.
 */
class BookingController extends ApiController
{
    public function __construct(
        private readonly BookingService $service,
        private readonly BillingService $billing,
    ) {}

    #[OA\Get(
        path: '/owner/bookings',
        operationId: 'ownerListBookings',
        summary: 'Daftar pesanan (20 per halaman)',
        security: [['sanctum' => []]],
        tags: ['Pemilik'],
        parameters: [new OA\QueryParameter(name: 'status', description: 'Filter status', required: false, schema: new OA\Schema(type: 'string', enum: ['pending', 'awaiting_payment', 'payment_review', 'active', 'completed', 'rejected', 'cancelled', 'expired'])), new OA\QueryParameter(name: 'q', description: 'Cari kode, nama, atau nomor WA', required: false, schema: new OA\Schema(type: 'string', maxLength: 100)), new OA\QueryParameter(name: 'page', description: 'Halaman', required: false, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 200, description: 'Daftar pesanan', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/OwnerBooking')), new OA\Property(property: 'meta', ref: '#/components/schemas/PageMeta')])])),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Booking::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(BookingStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $bookings = Booking::query()
            ->with(['property:id,name,slug', 'room:id,code', 'roomType:id,name'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->search($filters['q'] ?? null)
            ->latest()
            ->paginate(20);

        return $this->ok(OwnerBookingResource::collection($bookings->getCollection()), meta: [
            'current_page' => $bookings->currentPage(),
            'last_page' => $bookings->lastPage(),
            'total' => $bookings->total(),
            'counts' => Booking::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    #[OA\Get(
        path: '/owner/bookings/{booking}',
        operationId: 'ownerShowBooking',
        summary: 'Detail pesanan + pembayaran & tagihan',
        security: [['sanctum' => []]],
        tags: ['Pemilik'],
        parameters: [new OA\PathParameter(name: 'booking', description: 'Kode pesanan', required: true, schema: new OA\Schema(type: 'string'), example: 'KS-261201-AB12C')],
        responses: [
            new OA\Response(response: 200, description: 'Detail pesanan', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/OwnerBooking')])])),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function show(Booking $booking): JsonResponse
    {
        Gate::authorize('view', $booking);

        return $this->ok(new OwnerBookingResource($this->loadDetail($booking)));
    }

    #[OA\Post(
        path: '/owner/bookings/{booking}/confirm',
        operationId: 'ownerConfirmBooking',
        summary: 'Konfirmasi pengajuan (kamar ditahan)',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(required: false, content: new OA\JsonContent(properties: [new OA\Property(property: 'note', type: 'string', description: 'Catatan (opsional), maks. 255 karakter')])),
        tags: ['Pemilik'],
        parameters: [new OA\PathParameter(name: 'booking', description: 'Kode pesanan', required: true, schema: new OA\Schema(type: 'string'), example: 'KS-261201-AB12C')],
        responses: [
            new OA\Response(response: 200, description: 'Dikonfirmasi', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/OwnerBooking')])])),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function confirm(OwnerBookingActionRequest $request, Booking $booking): JsonResponse
    {
        return $this->run($booking, fn () => $this->service->confirm($booking, $request->validated('note')),
            'Pesanan dikonfirmasi. Kamar ditahan dan penyewa dikirimi instruksi pembayaran.');
    }

    #[OA\Post(
        path: '/owner/bookings/{booking}/reject',
        operationId: 'ownerRejectBooking',
        summary: 'Tolak pengajuan',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(required: false, content: new OA\JsonContent(properties: [new OA\Property(property: 'note', type: 'string', description: 'Catatan (opsional), maks. 255 karakter')])),
        tags: ['Pemilik'],
        parameters: [new OA\PathParameter(name: 'booking', description: 'Kode pesanan', required: true, schema: new OA\Schema(type: 'string'), example: 'KS-261201-AB12C')],
        responses: [
            new OA\Response(response: 200, description: 'Ditolak', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/OwnerBooking')])])),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function reject(OwnerBookingActionRequest $request, Booking $booking): JsonResponse
    {
        return $this->run($booking, fn () => $this->service->reject($booking, $request->validated('note')), 'Pengajuan ditolak.');
    }

    #[OA\Post(
        path: '/owner/bookings/{booking}/cancel',
        operationId: 'ownerCancelBooking',
        summary: 'Batalkan pesanan (kamar dilepas)',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(required: false, content: new OA\JsonContent(properties: [new OA\Property(property: 'note', type: 'string', description: 'Catatan (opsional), maks. 255 karakter')])),
        tags: ['Pemilik'],
        parameters: [new OA\PathParameter(name: 'booking', description: 'Kode pesanan', required: true, schema: new OA\Schema(type: 'string'), example: 'KS-261201-AB12C')],
        responses: [
            new OA\Response(response: 200, description: 'Dibatalkan', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/OwnerBooking')])])),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function cancel(OwnerBookingActionRequest $request, Booking $booking): JsonResponse
    {
        return $this->run($booking, fn () => $this->service->cancel($booking, $request->validated('note')), 'Pesanan dibatalkan dan kamar dilepas.');
    }

    #[OA\Post(
        path: '/owner/bookings/{booking}/complete',
        operationId: 'ownerCompleteBooking',
        summary: 'Tandai masa sewa selesai',
        security: [['sanctum' => []]],
        tags: ['Pemilik'],
        parameters: [new OA\PathParameter(name: 'booking', description: 'Kode pesanan', required: true, schema: new OA\Schema(type: 'string'), example: 'KS-261201-AB12C')],
        responses: [
            new OA\Response(response: 200, description: 'Selesai', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/OwnerBooking')])])),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function complete(OwnerBookingActionRequest $request, Booking $booking): JsonResponse
    {
        return $this->run($booking, fn () => $this->service->complete($booking), 'Masa sewa ditandai selesai.');
    }

    #[OA\Post(
        path: '/owner/bookings/{booking}/payments/{payment}/verify',
        operationId: 'ownerVerifyPayment',
        summary: 'Verifikasi bukti bayar',
        description: 'Pembayaran awal mengaktifkan pesanan; pembayaran tagihan menandai tagihan lunas.',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(required: false, content: new OA\JsonContent(properties: [new OA\Property(property: 'note', type: 'string', description: 'Catatan (opsional), maks. 255 karakter')])),
        tags: ['Pemilik'],
        parameters: [new OA\PathParameter(name: 'booking', description: 'Kode pesanan', required: true, schema: new OA\Schema(type: 'string'), example: 'KS-261201-AB12C'), new OA\PathParameter(name: 'payment', description: 'ID pembayaran (milik pesanan di URL)', required: true, schema: new OA\Schema(type: 'string'), example: '9')],
        responses: [
            new OA\Response(response: 200, description: 'Terverifikasi', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/OwnerBooking')])])),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function verifyPayment(OwnerBookingActionRequest $request, Booking $booking, Payment $payment): JsonResponse
    {
        $note = $request->validated('note');

        return $payment->invoice_id !== null
            ? $this->run($booking, fn () => $this->billing->verifyPayment($payment, $request->user(), $note), 'Pembayaran tagihan terverifikasi.')
            : $this->run($booking, fn () => $this->service->verifyPayment($payment, $request->user(), $note), 'Pembayaran terverifikasi. Pesanan aktif.');
    }

    #[OA\Post(
        path: '/owner/bookings/{booking}/payments/{payment}/reject',
        operationId: 'ownerRejectPayment',
        summary: 'Tolak bukti bayar',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['note'], properties: [new OA\Property(property: 'note', type: 'string', description: 'Alasan penolakan, dikirim ke penyewa', example: 'Nominal tidak sesuai')])),
        tags: ['Pemilik'],
        parameters: [new OA\PathParameter(name: 'booking', description: 'Kode pesanan', required: true, schema: new OA\Schema(type: 'string'), example: 'KS-261201-AB12C'), new OA\PathParameter(name: 'payment', description: 'ID pembayaran (milik pesanan di URL)', required: true, schema: new OA\Schema(type: 'string'), example: '9')],
        responses: [
            new OA\Response(response: 200, description: 'Ditolak', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/OwnerBooking')])])),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function rejectPayment(OwnerBookingActionRequest $request, Booking $booking, Payment $payment): JsonResponse
    {
        $note = (string) $request->validated('note');

        return $payment->invoice_id !== null
            ? $this->run($booking, fn () => $this->billing->rejectPayment($payment, $request->user(), $note), 'Bukti tagihan ditolak.')
            : $this->run($booking, fn () => $this->service->rejectPayment($payment, $request->user(), $note), 'Bukti pembayaran ditolak.');
    }

    /** Bukti transfer dari disk privat — hanya lewat token pemilik. */
    #[OA\Get(
        path: '/owner/payments/{payment}/proof',
        operationId: 'ownerPaymentProof',
        summary: 'Unduh berkas bukti bayar',
        security: [['sanctum' => []]],
        tags: ['Pemilik'],
        parameters: [new OA\PathParameter(name: 'payment', description: 'ID pembayaran', required: true, schema: new OA\Schema(type: 'string'), example: '9')],
        responses: [
            new OA\Response(response: 200, description: 'Berkas bukti (gambar/PDF)', content: [new OA\MediaType(mediaType: 'image/*', schema: new OA\Schema(type: 'string', format: 'binary')), new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary'))]),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function proof(Payment $payment): StreamedResponse
    {
        $payment->loadMissing('booking');
        Gate::authorize('view', $payment->booking);

        abort_if($payment->proof_path === null || ! Storage::disk(Payment::PROOF_DISK)->exists($payment->proof_path), 404, 'Bukti pembayaran tidak ditemukan.');

        return Storage::disk(Payment::PROOF_DISK)->response($payment->proof_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    /**
     * Jalankan aksi service; error status (mis. sudah dikonfirmasi) → 422 field `action`.
     *
     * @throws ValidationException
     */
    private function run(Booking $booking, callable $action, string $success): JsonResponse
    {
        try {
            $action();
        } catch (BookingStateException $e) {
            throw ValidationException::withMessages(['action' => $e->getMessage()]);
        }

        return $this->ok(new OwnerBookingResource($this->loadDetail($booking->refresh())), $success);
    }

    private function loadDetail(Booking $booking): Booking
    {
        return $booking->load([
            'property', 'room', 'roomType',
            'payments' => fn ($q) => $q->latest(),
            'payments.invoice:id,number',
            'invoices' => fn ($q) => $q->orderBy('due_date'),
            'invoices.booking', 'invoices.property:id,name', 'invoices.room:id,code',
        ]);
    }
}
