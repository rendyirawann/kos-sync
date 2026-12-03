<?php

namespace App\Http\Controllers\Api\V1\Owner;

use App\Enums\InvoiceStatus;
use App\Exceptions\BookingStateException;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\MarkInvoicePaidRequest;
use App\Http\Resources\V1\Owner\OwnerInvoiceResource;
use App\Models\Invoice;
use App\Services\BillingService;
use App\Support\ActivityRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Tagihan bulanan dari aplikasi: daftar per status, tandai lunas, kirim pengingat.
 */
class InvoiceController extends ApiController
{
    public function __construct(private readonly BillingService $billing) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('booking.manage');

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['open', 'overdue', 'payment_review', 'paid', 'all'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $status = $filters['status'] ?? 'open';

        $invoices = Invoice::query()
            ->with(['booking', 'room:id,code', 'property:id,name'])
            ->when($status === 'open', fn ($q) => $q->open())
            ->when($status === 'overdue', fn ($q) => $q->overdue())
            ->when($status === 'payment_review', fn ($q) => $q->where('status', InvoiceStatus::PaymentReview->value))
            ->when($status === 'paid', fn ($q) => $q->where('status', InvoiceStatus::Paid->value))
            ->orderByRaw('CASE WHEN status = ? THEN 0 WHEN status = ? THEN 1 ELSE 2 END', [InvoiceStatus::PaymentReview->value, InvoiceStatus::Unpaid->value])
            ->orderBy('due_date')
            ->paginate(25);

        return $this->ok(OwnerInvoiceResource::collection($invoices->getCollection()), meta: [
            'current_page' => $invoices->currentPage(),
            'last_page' => $invoices->lastPage(),
            'total' => $invoices->total(),
            'counts' => [
                'open' => Invoice::query()->open()->count(),
                'overdue' => Invoice::query()->overdue()->count(),
                'payment_review' => Invoice::query()->where('status', InvoiceStatus::PaymentReview->value)->count(),
            ],
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function markPaid(MarkInvoicePaidRequest $request, Invoice $invoice): JsonResponse
    {
        try {
            $this->billing->markPaid($invoice, $request->user(), (string) $request->validated('paid_via'), $request->validated('note'));
        } catch (BookingStateException $e) {
            throw ValidationException::withMessages(['action' => $e->getMessage()]);
        }

        return $this->ok($this->resource($invoice), 'Tagihan '.$invoice->number.' ditandai lunas.');
    }

    /**
     * @throws ValidationException
     */
    public function remind(Invoice $invoice): JsonResponse
    {
        Gate::authorize('booking.manage');

        if (! $invoice->status->isOpen()) {
            throw ValidationException::withMessages(['action' => 'Tagihan ini sudah tidak perlu diingatkan.']);
        }

        $channels = $this->billing->remind($invoice);
        ActivityRecorder::updated('tagihan', 'Mengirim pengingat tagihan '.$invoice->number.' (aplikasi)', [], ['channels' => $channels], $invoice);

        return $this->ok($this->resource($invoice), $channels === []
            ? 'Penghuni tidak punya email & gateway WA belum aktif — kirim lewat tombol WhatsApp.'
            : 'Pengingat terkirim via '.implode(' & ', $channels).'.');
    }

    private function resource(Invoice $invoice): OwnerInvoiceResource
    {
        return new OwnerInvoiceResource($invoice->refresh()->load(['booking', 'room:id,code', 'property:id,name']));
    }
}
