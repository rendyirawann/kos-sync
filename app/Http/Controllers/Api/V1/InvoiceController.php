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
use OpenApi\Attributes as OA;

/**
 * Pembayaran tagihan bulanan dari aplikasi (bukti transfer).
 */
class InvoiceController extends ApiController
{
    public function __construct(private readonly BillingService $billing) {}

    /**
     * @throws ValidationException
     */
    #[OA\Post(
        path: '/invoices/{invoice}/payments',
        operationId: 'submitInvoicePayment',
        summary: 'Kirim bukti bayar tagihan bulanan',
        requestBody: new OA\RequestBody(required: true, content: new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(required: ['phone', 'payer_name', 'payment_method', 'amount', 'transferred_at'], properties: [new OA\Property(property: 'phone', type: 'string', description: 'Nomor WA yang dipakai saat mengajukan sewa', example: '081234567890'), new OA\Property(property: 'payer_name', type: 'string', example: 'Siti Aminah'), new OA\Property(property: 'payment_method', type: 'string', description: 'Salah satu dari GET /config → payment_methods', example: 'Transfer Bank'), new OA\Property(property: 'amount', type: 'integer', example: 950000), new OA\Property(property: 'transferred_at', type: 'string', format: 'date', description: 'Maks. 30 hari ke belakang', example: '2026-12-03'), new OA\Property(property: 'proof', type: 'string', format: 'binary', description: 'jpg/jpeg/png/webp/pdf; wajib kecuali metode Tunai'), new OA\Property(property: 'notes', type: 'string', nullable: true)]))),
        tags: ['Penyewa'],
        parameters: [new OA\PathParameter(name: 'invoice', description: 'Nomor tagihan', required: true, schema: new OA\Schema(type: 'string'), example: 'INV-202612-0001')],
        responses: [
            new OA\Response(response: 201, description: 'Bukti terkirim', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Invoice')])])),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        ],
    )]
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
