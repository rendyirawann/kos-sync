<?php

namespace App\Http\Controllers\Api\V1\Owner;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Resources\V1\Owner\OwnerInvoiceResource;
use App\Services\OwnerSummaryService;
use Illuminate\Http\JsonResponse;

/**
 * Ringkasan pemilik untuk beranda aplikasi (angka sama dengan panel web).
 */
class DashboardController extends ApiController
{
    public function __invoke(OwnerSummaryService $summary): JsonResponse
    {
        return $this->ok([
            'kpi' => $summary->kpi(),
            'chart' => $summary->revenueChart(),
            'due_soon' => OwnerInvoiceResource::collection($summary->dueSoon()),
        ]);
    }
}
