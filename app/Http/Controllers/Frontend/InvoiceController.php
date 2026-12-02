<?php

namespace App\Http\Controllers\Frontend;

use App\Exceptions\BookingStateException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StorePaymentRequest;
use App\Models\Invoice;
use App\Services\BillingService;
use App\Support\KosSettings;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Halaman tagihan bulanan untuk penghuni (dibuka dari link pengingat, signed URL).
 */
class InvoiceController extends Controller
{
    public function __construct(private readonly BillingService $billing) {}

    public function show(Invoice $invoice): View
    {
        $invoice->load(['booking.property', 'booking.room', 'payments']);

        $waOwner = WhatsApp::link(
            WhatsApp::ownerNumber($invoice->booking->property),
            'Halo, saya ' . $invoice->booking->customer_name . ' (kamar ' . $invoice->booking->room->code . '). Saya sudah membayar tagihan ' . $invoice->number . ' periode ' . $invoice->periodLabel() . '.',
        );

        return view('frontend.invoice', [
            'invoice' => $invoice,
            'paymentInstructions' => (string) KosSettings::get('payment_instructions'),
            'paymentMethods' => config('kos.payment_methods'),
            'formUrl' => $invoice->paymentFormUrl(),
            'waOwner' => $waOwner,
        ]);
    }

    public function storePayment(StorePaymentRequest $request, Invoice $invoice): RedirectResponse
    {
        try {
            $this->billing->submitPayment($invoice, $request->safe()->except('proof'), $request->file('proof'));
        } catch (BookingStateException $e) {
            return redirect()->to($invoice->payUrl())->with('error', $e->getMessage());
        }

        return redirect()->to($invoice->payUrl())->with('success', 'Bukti pembayaran terkirim. Pemilik kos akan memverifikasi, terima kasih!');
    }
}
