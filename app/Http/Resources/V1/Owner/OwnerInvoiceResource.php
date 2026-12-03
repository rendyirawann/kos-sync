<?php

namespace App\Http\Resources\V1\Owner;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Services\BillingService;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Tagihan bulanan dari sisi pemilik, termasuk link WA pengingat siap kirim.
 *
 * @mixin Invoice
 */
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
