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
use OpenApi\Attributes as OA;

/**
 * Tagihan bulanan dari aplikasi: daftar per status, tandai lunas, kirim pengingat.
 */
class InvoiceController extends ApiController
{
    public function __construct(private readonly BillingService $billing) {}

    #[OA\Get(
        path: '/owner/invoices',
        operationId: 'ownerListInvoices',
        summary: 'Daftar tagihan (25 per halaman)',
        security: [['sanctum' => []]],
        tags: ['Pemilik'],
        parameters: [new OA\QueryParameter(name: 'status', description: 'Bawaan: open', required: false, schema: new OA\Schema(type: 'string', default: 'open', enum: ['open', 'overdue', 'payment_review', 'paid', 'all'])), new OA\QueryParameter(name: 'page', description: 'Halaman', required: false, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 200, description: 'Daftar tagihan', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/OwnerInvoice')), new OA\Property(property: 'meta', ref: '#/components/schemas/PageMeta')])])),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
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
    #[OA\Post(
        path: '/owner/invoices/{invoice}/mark-paid',
        operationId: 'ownerMarkInvoicePaid',
        summary: 'Tandai tagihan lunas (bayar di luar aplikasi)',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['paid_via'], properties: [new OA\Property(property: 'paid_via', type: 'string', description: 'Salah satu dari GET /config → payment_methods', example: 'Tunai'), new OA\Property(property: 'note', type: 'string', nullable: true)])),
        tags: ['Pemilik'],
        parameters: [new OA\PathParameter(name: 'invoice', description: 'Nomor tagihan', required: true, schema: new OA\Schema(type: 'string'), example: 'INV-202612-0001')],
        responses: [
            new OA\Response(response: 200, description: 'Lunas', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/OwnerInvoice')])])),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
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
    #[OA\Post(
        path: '/owner/invoices/{invoice}/remind',
        operationId: 'ownerRemindInvoice',
        summary: 'Kirim pengingat tagihan (email/WA gateway)',
        security: [['sanctum' => []]],
        tags: ['Pemilik'],
        parameters: [new OA\PathParameter(name: 'invoice', description: 'Nomor tagihan', required: true, schema: new OA\Schema(type: 'string'), example: 'INV-202612-0001')],
        responses: [
            new OA\Response(response: 200, description: 'Pengingat diproses', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/OwnerInvoice')])])),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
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
