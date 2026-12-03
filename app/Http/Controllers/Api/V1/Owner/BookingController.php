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

    public function show(Booking $booking): JsonResponse
    {
        Gate::authorize('view', $booking);

        return $this->ok(new OwnerBookingResource($this->loadDetail($booking)));
    }

    public function confirm(OwnerBookingActionRequest $request, Booking $booking): JsonResponse
    {
        return $this->run($booking, fn () => $this->service->confirm($booking, $request->validated('note')),
            'Pesanan dikonfirmasi. Kamar ditahan dan penyewa dikirimi instruksi pembayaran.');
    }

    public function reject(OwnerBookingActionRequest $request, Booking $booking): JsonResponse
    {
        return $this->run($booking, fn () => $this->service->reject($booking, $request->validated('note')), 'Pengajuan ditolak.');
    }

    public function cancel(OwnerBookingActionRequest $request, Booking $booking): JsonResponse
    {
        return $this->run($booking, fn () => $this->service->cancel($booking, $request->validated('note')), 'Pesanan dibatalkan dan kamar dilepas.');
    }

    public function complete(OwnerBookingActionRequest $request, Booking $booking): JsonResponse
    {
        return $this->run($booking, fn () => $this->service->complete($booking), 'Masa sewa ditandai selesai.');
    }

    public function verifyPayment(OwnerBookingActionRequest $request, Booking $booking, Payment $payment): JsonResponse
    {
        $note = $request->validated('note');

        return $payment->invoice_id !== null
            ? $this->run($booking, fn () => $this->billing->verifyPayment($payment, $request->user(), $note), 'Pembayaran tagihan terverifikasi.')
            : $this->run($booking, fn () => $this->service->verifyPayment($payment, $request->user(), $note), 'Pembayaran terverifikasi. Pesanan aktif.');
    }

    public function rejectPayment(OwnerBookingActionRequest $request, Booking $booking, Payment $payment): JsonResponse
    {
        $note = (string) $request->validated('note');

        return $payment->invoice_id !== null
            ? $this->run($booking, fn () => $this->billing->rejectPayment($payment, $request->user(), $note), 'Bukti tagihan ditolak.')
            : $this->run($booking, fn () => $this->service->rejectPayment($payment, $request->user(), $note), 'Bukti pembayaran ditolak.');
    }

    /** Bukti transfer dari disk privat — hanya lewat token pemilik. */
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
