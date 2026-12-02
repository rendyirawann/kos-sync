<?php

namespace App\Http\Controllers\Backend\Kos;

use App\Enums\InvoiceStatus;
use App\Exceptions\BookingStateException;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Property;
use App\Services\BillingService;
use App\Services\WhatsAppGateway;
use App\Support\ActivityRecorder;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Tagihan & Pembayaran: daftar tagihan bulanan penghuni, tandai lunas,
 * kirim pengingat manual, dan jalankan siklus penagihan.
 */
class InvoiceController extends Controller
{
    public function __construct(private readonly BillingService $billing) {}

    public function index(Request $request, WhatsAppGateway $gateway): View
    {
        Gate::authorize('booking.manage');

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['open', 'overdue', 'payment_review', 'paid', 'all'])],
            'property' => ['nullable', 'integer'],
        ]);
        $status = $filters['status'] ?? 'open';

        $invoices = Invoice::query()
            ->with(['booking.property:id,name,whatsapp', 'booking.room:id,code', 'room:id,code', 'property:id,name', 'payments'])
            ->when($filters['property'] ?? null, fn ($q, $id) => $q->where('property_id', $id))
            ->when($status === 'open', fn ($q) => $q->open())
            ->when($status === 'overdue', fn ($q) => $q->overdue())
            ->when($status === 'payment_review', fn ($q) => $q->where('status', InvoiceStatus::PaymentReview->value))
            ->when($status === 'paid', fn ($q) => $q->where('status', InvoiceStatus::Paid->value))
            ->orderByRaw('CASE WHEN status = ? THEN 0 WHEN status = ? THEN 1 ELSE 2 END', [InvoiceStatus::PaymentReview->value, InvoiceStatus::Unpaid->value])
            ->orderBy('due_date')
            ->paginate(25)
            ->withQueryString();

        return view('owner.invoices.index', [
            'invoices' => $invoices,
            'waLinks' => $invoices->getCollection()->mapWithKeys(fn (Invoice $i) => [
                $i->id => WhatsApp::link($i->booking->customer_phone, $this->billing->reminderMessage($i)),
            ]),
            'counts' => [
                'open' => Invoice::query()->open()->count(),
                'overdue' => Invoice::query()->overdue()->count(),
                'payment_review' => Invoice::query()->where('status', InvoiceStatus::PaymentReview->value)->count(),
            ],
            'properties' => Property::query()->ordered()->get(['id', 'name']),
            'filters' => ['status' => $status, 'property' => $filters['property'] ?? null],
            'gatewayEnabled' => $gateway->enabled(),
        ]);
    }

    /** Tandai lunas manual (mis. dibayar tunai langsung). */
    public function markPaid(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('booking.manage');
        $data = $request->validate([
            'paid_via' => ['required', 'string', Rule::in(config('kos.payment_methods'))],
            'note' => ['nullable', 'string', 'max:255'],
        ], [], ['paid_via' => 'metode pembayaran', 'note' => 'catatan']);

        try {
            $this->billing->markPaid($invoice, $request->user(), $data['paid_via'], $data['note'] ?? null);
        } catch (BookingStateException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Tagihan ' . $invoice->number . ' ditandai lunas.');
    }

    /** Kirim pengingat sekarang (email + WA gateway bila aktif). */
    public function remind(Invoice $invoice): RedirectResponse
    {
        Gate::authorize('booking.manage');

        if (! $invoice->status->isOpen()) {
            return back()->with('error', 'Tagihan ini sudah tidak perlu diingatkan.');
        }

        $channels = $this->billing->remind($invoice);
        ActivityRecorder::updated('tagihan', 'Mengirim pengingat tagihan ' . $invoice->number, [], ['channels' => $channels], $invoice);

        return back()->with('success', $channels === []
            ? 'Penghuni tidak punya email & gateway WA belum aktif — gunakan tombol "Ingatkan WA".'
            : 'Pengingat terkirim via ' . implode(' & ', $channels) . '.');
    }

    /** Jalankan pembuatan tagihan & pengingat terjadwal sekarang (tanpa menunggu scheduler). */
    public function run(): RedirectResponse
    {
        Gate::authorize('booking.manage');

        $created = $this->billing->generateDue();
        $reminded = $this->billing->sendScheduledReminders();

        return back()->with('success', "Selesai: {$created} tagihan baru, {$reminded} pengingat dikirim.");
    }
}
