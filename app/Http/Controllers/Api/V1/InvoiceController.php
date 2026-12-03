<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BookingStateException;
use App\Http\Requests\Api\CustomerPaymentRequest;
use App\Http\Resources\V1\InvoiceResource;
use App\Models\Invoice;
use App\Services\BillingService;
use App\Support\WhatsApp;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Pembayaran tagihan bulanan dari aplikasi (bukti transfer).
 */
class InvoiceController extends ApiController
{
    public function __construct(private readonly BillingService $billing) {}

    /**
     * @throws ValidationException
     */
    public function storePayment(CustomerPaymentRequest $request, Invoice $invoice): JsonResponse
    {
        $invoice->load('booking');

        // Nomor WA harus milik penyewa tagihan ini (tagihan tidak punya akun).
        if ($invoice->booking->customer_phone !== WhatsApp::normalize((string) $request->validated('phone'))) {
            throw ValidationException::withMessages(['phone' => 'Nomor WhatsApp tidak cocok dengan tagihan ini.']);
        }

        try {
            $this->billing->submitPayment($invoice, $request->safe()->except(['proof', 'phone']), $request->file('proof'));
        } catch (BookingStateException $e) {
            throw ValidationException::withMessages(['payment' => $e->getMessage()]);
        }

        return $this->ok(new InvoiceResource($invoice->refresh()), 'Bukti pembayaran tagihan terkirim.', 201);
    }
}
