<?php

namespace App\Http\Resources\V1;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * Tagihan bulanan untuk penyewa.
 *
 * @mixin Invoice
 */
#[OA\Schema(
    schema: 'Invoice',
    properties: [
        new OA\Property(property: 'number', type: 'string', example: 'INV-202612-0001'),
        new OA\Property(property: 'period_label', type: 'string', example: 'Desember 2026'),
        new OA\Property(property: 'due_date', type: 'string', format: 'date'),
        new OA\Property(property: 'amount', type: 'integer', example: 750000),
        new OA\Property(property: 'status', properties: [new OA\Property(property: 'value', type: 'string', example: 'unpaid'), new OA\Property(property: 'label', type: 'string', example: 'Belum Dibayar'), new OA\Property(property: 'tone', type: 'string', example: 'warning')], type: 'object'),
        new OA\Property(property: 'can_pay', type: 'boolean'),
        new OA\Property(property: 'paid_at', type: 'string', format: 'date-time', nullable: true),
    ],
)]
class InvoiceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $display = $this->displayStatus();

        return [
            'number' => $this->number,
            'period_label' => $this->periodLabel(),
            'due_date' => $this->due_date->toDateString(),
            'amount' => $this->amount,
            'status' => ['value' => $this->status->value, 'label' => $display['label'], 'tone' => $display['tone']],
            'can_pay' => $this->status === InvoiceStatus::Unpaid,
            'paid_at' => $this->paid_at?->toIso8601String(),
        ];
    }
}
