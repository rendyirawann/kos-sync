<?php

namespace App\Http\Resources\V1\Owner;

use App\Models\Booking;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Pesanan dari sisi pemilik: data penyewa lengkap + aksi yang diizinkan
 * oleh status saat ini (aturan diambil dari enum, bukan ditebak aplikasi).
 *
 * @mixin Booking
 */
class OwnerBookingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $status = $this->status;

        return [
            'code' => $this->code,
            'status' => ['value' => $status->value, 'label' => $status->label(), 'color' => $status->color()],
            'property' => ['name' => $this->property->name, 'slug' => $this->property->slug],
            'room' => ['code' => $this->room->code],
            'room_type' => ['name' => $this->roomType->name],
            'customer' => [
                'name' => $this->customer_name,
                'phone' => $this->customer_phone,
                'email' => $this->customer_email,
                'gender' => $this->customer_gender,
                'occupation' => $this->customer_occupation,
            ],
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->endDate()->toDateString(),
            'duration_months' => $this->duration_months,
            'monthly_price' => $this->monthly_price,
            'deposit' => $this->deposit,
            'total_amount' => $this->total_amount,
            'payment_due_at' => $this->payment_due_at?->toIso8601String(),
            'notes' => $this->notes,
            'admin_notes' => $this->admin_notes,
            'actions' => [
                'confirm' => $status->canBeConfirmed(),
                'reject' => $status->canBeRejected(),
                'cancel' => $status->canBeCancelled(),
                'complete' => $status->canBeCompleted(),
            ],
            'payments' => OwnerPaymentResource::collection($this->whenLoaded('payments')),
            'invoices' => OwnerInvoiceResource::collection($this->whenLoaded('invoices')),
            'whatsapp_customer_url' => WhatsApp::ownerToCustomer($this->resource),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
