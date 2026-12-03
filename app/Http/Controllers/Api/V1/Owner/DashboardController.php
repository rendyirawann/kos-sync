<?php

namespace App\Http\Controllers\Api\V1\Owner;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Resources\V1\Owner\OwnerInvoiceResource;
use App\Services\OwnerSummaryService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

/**
 * Ringkasan pemilik untuk beranda aplikasi (angka sama dengan panel web).
 */
class DashboardController extends ApiController
{
    #[OA\Get(
        path: '/owner/dashboard',
        operationId: 'ownerDashboard',
        summary: 'Ringkasan: KPI, grafik 6 bulan, tagihan jatuh tempo',
        security: [['sanctum' => []]],
        tags: ['Pemilik'],
        responses: [
            new OA\Response(response: 200, description: 'Ringkasan', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', properties: [new OA\Property(property: 'kpi', properties: [new OA\Property(property: 'revenue', type: 'integer'), new OA\Property(property: 'occupancy', type: 'integer'), new OA\Property(property: 'occupied', type: 'integer'), new OA\Property(property: 'rooms', type: 'integer'), new OA\Property(property: 'available', type: 'integer'), new OA\Property(property: 'unpaid_amount', type: 'integer'), new OA\Property(property: 'unpaid_count', type: 'integer'), new OA\Property(property: 'overdue_count', type: 'integer'), new OA\Property(property: 'pending_bookings', type: 'integer'), new OA\Property(property: 'payment_review', type: 'integer')], type: 'object'), new OA\Property(property: 'chart', type: 'array', items: new OA\Items(properties: [new OA\Property(property: 'label', type: 'string', example: 'Des'), new OA\Property(property: 'value', type: 'integer'), new OA\Property(property: 'current', type: 'boolean')], type: 'object')), new OA\Property(property: 'due_soon', type: 'array', items: new OA\Items(ref: '#/components/schemas/OwnerInvoice'))], type: 'object')])])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function __invoke(OwnerSummaryService $summary): JsonResponse
    {
        return $this->ok([
            'kpi' => $summary->kpi(),
            'chart' => $summary->revenueChart(),
            'due_soon' => OwnerInvoiceResource::collection($summary->dueSoon()),
        ]);
    }
}
