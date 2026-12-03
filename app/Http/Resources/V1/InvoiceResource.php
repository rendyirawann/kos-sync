<?php

namespace App\Http\Resources\V1;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Tagihan bulanan untuk penyewa.
 *
 * @mixin Invoice
 */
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
