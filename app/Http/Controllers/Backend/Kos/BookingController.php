<?php

namespace App\Http\Controllers\Backend\Kos;

use App\Enums\BookingStatus;
use App\Exceptions\BookingStateException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kos\BookingActionRequest;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Property;
use App\Services\BillingService;
use App\Services\BookingService;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Kelola pengajuan sewa: konfirmasi, tolak, batalkan, verifikasi pembayaran, selesai.
 */
class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $service,
        private readonly BillingService $billing,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Booking::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(BookingStatus::class)],
            'property' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        return view('owner.bookings.index', [
            'bookings' => Booking::query()
                ->with(['property:id,name', 'room:id,code', 'roomType:id,name'])
                ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
                ->when($filters['property'] ?? null, fn ($q, $id) => $q->where('property_id', $id))
                ->search($filters['q'] ?? null)
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'counts' => Booking::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'properties' => Property::query()->ordered()->get(['id', 'name']),
            'statuses' => BookingStatus::cases(),
            'filters' => $filters,
        ]);
    }

    public function show(Booking $booking): View
    {
        Gate::authorize('view', $booking);

        $booking->load(['property', 'room', 'roomType', 'payments.reviewer', 'payments.invoice', 'invoices']);

        return view('owner.bookings.show', [
            'booking' => $booking,
            'waCustomer' => WhatsApp::ownerToCustomer($booking),
            'trackingUrl' => $booking->trackingUrl(),
        ]);
    }

    public function confirm(BookingActionRequest $request, Booking $booking): RedirectResponse
    {
        return $this->run(fn () => $this->service->confirm($booking, $request->validated('note')),
            'Pesanan dikonfirmasi. Kamar ditahan dan penyewa sudah dikirimi email instruksi pembayaran. Kirim juga via WhatsApp dengan tombol hijau.');
    }

    public function reject(BookingActionRequest $request, Booking $booking): RedirectResponse
    {
        return $this->run(fn () => $this->service->reject($booking, $request->validated('note')), 'Pengajuan ditolak dan penyewa sudah diberi tahu via email.');
    }

    public function cancel(BookingActionRequest $request, Booking $booking): RedirectResponse
    {
        return $this->run(fn () => $this->service->cancel($booking, $request->validated('note')), 'Pesanan dibatalkan dan kamar dilepas kembali.');
    }

    public function complete(BookingActionRequest $request, Booking $booking): RedirectResponse
    {
        return $this->run(fn () => $this->service->complete($booking), 'Masa sewa ditandai selesai. Kamar kembali tersedia.');
    }

    public function verifyPayment(BookingActionRequest $request, Booking $booking, Payment $payment): RedirectResponse
    {
        if ($payment->invoice_id !== null) {
            return $this->run(fn () => $this->billing->verifyPayment($payment, $request->user(), $request->validated('note')), 'Pembayaran tagihan terverifikasi dan ditandai lunas.');
        }

        return $this->run(fn () => $this->service->verifyPayment($payment, $request->user(), $request->validated('note')),
            'Pembayaran terverifikasi. Pesanan aktif dan kamar berstatus Terisi.');
    }

    public function rejectPayment(BookingActionRequest $request, Booking $booking, Payment $payment): RedirectResponse
    {
        if ($payment->invoice_id !== null) {
            return $this->run(fn () => $this->billing->rejectPayment($payment, $request->user(), (string) $request->validated('note')), 'Bukti tagihan ditolak. Pengingat ke penghuni tetap berjalan.');
        }

        return $this->run(fn () => $this->service->rejectPayment($payment, $request->user(), (string) $request->validated('note')),
            'Bukti pembayaran ditolak. Penyewa diminta mengirim ulang.');
    }

    /** Tampilkan bukti transfer (disk privat) — hanya untuk admin yang berhak. */
    public function proof(Booking $booking, Payment $payment): StreamedResponse
    {
        Gate::authorize('view', $booking);

        abort_if($payment->proof_path === null || ! Storage::disk(Payment::PROOF_DISK)->exists($payment->proof_path), 404, 'Bukti pembayaran tidak ditemukan.');

        return Storage::disk(Payment::PROOF_DISK)->response($payment->proof_path, 'bukti-' . $booking->code . '.' . pathinfo($payment->proof_path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'",
        ], 'inline');
    }

    /** Jalankan aksi service dan ubah BookingStateException menjadi flash error. */
    private function run(callable $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (BookingStateException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $success);
    }
}
