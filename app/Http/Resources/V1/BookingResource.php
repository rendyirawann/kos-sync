<?php

namespace App\Http\Resources\V1;

use App\Models\Booking;
use App\Models\Payment;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Pesanan dari sudut pandang penyewa (tanpa IP, tanpa catatan internal kecuali yang relevan).
 *
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $latest = $this->relationLoaded('latestPayment') ? $this->latestPayment : null;

        return [
            'code' => $this->code,
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'hint' => $this->status->customerHint(),
                'color' => $this->status->color(),
            ],
            'property' => [
                'name' => $this->property->name,
                'slug' => $this->property->slug,
                'address' => $this->property->fullAddress(),
            ],
            'room' => ['code' => $this->room->code],
            'room_type' => ['name' => $this->roomType->name],
            'customer_name' => $this->customer_name,
            'customer_phone' => $this->customer_phone,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->endDate()->toDateString(),
            'duration_months' => $this->duration_months,
            'monthly_price' => $this->monthly_price,
            'deposit' => $this->deposit,
            'total_amount' => $this->total_amount,
            'payment_due_at' => $this->payment_due_at?->toIso8601String(),
            'accepts_payment' => $this->status->acceptsPayment(),
            'owner_note' => in_array($this->status->value, ['rejected', 'cancelled', 'awaiting_payment'], true) ? $this->admin_notes : null,
            'latest_payment' => $latest instanceof Payment ? [
                'amount' => $latest->amount,
                'method' => $latest->payment_method,
                'status' => ['value' => $latest->status->value, 'label' => $latest->status->label()],
                'review_notes' => $latest->review_notes,
            ] : null,
            'invoices' => InvoiceResource::collection($this->whenLoaded('invoices')),
            'whatsapp_url' => $this->status->value === 'pending' ? WhatsApp::bookingToOwner($this->resource) : null,
            'web_url' => $this->trackingUrl(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
