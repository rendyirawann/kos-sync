<?php

namespace App\Http\Resources\V1\Owner;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Services\BillingService;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * Tagihan bulanan dari sisi pemilik, termasuk link WA pengingat siap kirim.
 *
 * @mixin Invoice
 */
#[OA\Schema(
    schema: 'OwnerInvoice',
    properties: [
        new OA\Property(property: 'number', type: 'string', example: 'INV-202612-0001'),
        new OA\Property(property: 'period_label', type: 'string', example: 'Desember 2026'),
        new OA\Property(property: 'due_date', type: 'string', format: 'date'),
        new OA\Property(property: 'amount', type: 'integer', example: 750000),
        new OA\Property(property: 'status', properties: [new OA\Property(property: 'value', type: 'string', example: 'unpaid'), new OA\Property(property: 'label', type: 'string', example: 'Belum Dibayar'), new OA\Property(property: 'tone', type: 'string', example: 'warning')], type: 'object'),
        new OA\Property(property: 'is_open', type: 'boolean'),
        new OA\Property(property: 'is_overdue', type: 'boolean'),
        new OA\Property(property: 'paid_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'paid_via', type: 'string', nullable: true),
        new OA\Property(property: 'booking_code', type: 'string', nullable: true),
        new OA\Property(property: 'customer_name', type: 'string', nullable: true),
        new OA\Property(property: 'customer_phone', type: 'string', nullable: true),
        new OA\Property(property: 'property_name', type: 'string', nullable: true),
        new OA\Property(property: 'room_code', type: 'string', nullable: true),
        new OA\Property(property: 'whatsapp_reminder_url', description: 'wa.me berisi pesan pengingat (hanya bila belum dibayar)', type: 'string', nullable: true),
    ],
)]
class OwnerInvoiceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $display = $this->displayStatus();
        $booking = $this->relationLoaded('booking') ? $this->booking : null;

        return [
            'number' => $this->number,
            'period_label' => $this->periodLabel(),
            'due_date' => $this->due_date->toDateString(),
            'amount' => $this->amount,
            'status' => ['value' => $this->status->value, 'label' => $display['label'], 'tone' => $display['tone']],
            'is_open' => $this->status->isOpen(),
            'is_overdue' => $this->isOverdue(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'paid_via' => $this->paid_via,
            'booking_code' => $booking?->code,
            'customer_name' => $booking?->customer_name,
            'customer_phone' => $booking?->customer_phone,
            'property_name' => $this->relationLoaded('property') ? $this->property->name : null,
            'room_code' => $this->relationLoaded('room') ? $this->room->code : null,
            'whatsapp_reminder_url' => $booking !== null && $this->status === InvoiceStatus::Unpaid
                ? WhatsApp::link($booking->customer_phone, app(BillingService::class)->reminderMessage($this->resource))
                : null,
        ];
    }
}
