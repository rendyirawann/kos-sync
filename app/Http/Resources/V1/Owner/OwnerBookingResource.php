<?php

namespace App\Http\Resources\V1\Owner;

use App\Models\Booking;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * Pesanan dari sisi pemilik: data penyewa lengkap + aksi yang diizinkan
 * oleh status saat ini (aturan diambil dari enum, bukan ditebak aplikasi).
 *
 * @mixin Booking
 */
#[OA\Schema(
    schema: 'OwnerBooking',
    description: 'Pesanan dari sisi pemilik, lengkap dengan aksi yang diizinkan untuk status saat ini',
    properties: [
        new OA\Property(property: 'code', type: 'string', example: 'KS-261201-AB12C'),
        new OA\Property(property: 'status', properties: [
            new OA\Property(property: 'value', type: 'string', enum: ['pending', 'awaiting_payment', 'payment_review', 'active', 'completed', 'rejected', 'cancelled', 'expired']),
            new OA\Property(property: 'label', type: 'string', example: 'Menunggu Konfirmasi'),
            new OA\Property(property: 'color', type: 'string', example: 'warning'),
        ], type: 'object'),
        new OA\Property(property: 'property', properties: [new OA\Property(property: 'name', type: 'string'), new OA\Property(property: 'slug', type: 'string')], type: 'object'),
        new OA\Property(property: 'room', properties: [new OA\Property(property: 'code', type: 'string')], type: 'object'),
        new OA\Property(property: 'room_type', properties: [new OA\Property(property: 'name', type: 'string')], type: 'object'),
        new OA\Property(property: 'customer', properties: [
            new OA\Property(property: 'name', type: 'string'),
            new OA\Property(property: 'phone', type: 'string', example: '6281234567890'),
            new OA\Property(property: 'email', type: 'string', format: 'email'),
            new OA\Property(property: 'gender', type: 'string', enum: ['pria', 'wanita'], nullable: true),
            new OA\Property(property: 'occupation', type: 'string', nullable: true),
        ], type: 'object'),
        new OA\Property(property: 'start_date', type: 'string', format: 'date'),
        new OA\Property(property: 'end_date', type: 'string', format: 'date'),
        new OA\Property(property: 'duration_months', type: 'integer'),
        new OA\Property(property: 'monthly_price', type: 'integer'),
        new OA\Property(property: 'deposit', type: 'integer'),
        new OA\Property(property: 'total_amount', type: 'integer'),
        new OA\Property(property: 'payment_due_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'notes', type: 'string', nullable: true),
        new OA\Property(property: 'admin_notes', type: 'string', nullable: true),
        new OA\Property(property: 'actions', properties: [
            new OA\Property(property: 'confirm', type: 'boolean'),
            new OA\Property(property: 'reject', type: 'boolean'),
            new OA\Property(property: 'cancel', type: 'boolean'),
            new OA\Property(property: 'complete', type: 'boolean'),
        ], type: 'object'),
        new OA\Property(property: 'payments', description: 'Hanya di detail', type: 'array', items: new OA\Items(ref: '#/components/schemas/OwnerPayment')),
        new OA\Property(property: 'invoices', description: 'Hanya di detail', type: 'array', items: new OA\Items(ref: '#/components/schemas/OwnerInvoice')),
        new OA\Property(property: 'whatsapp_customer_url', type: 'string', format: 'uri'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ],
)]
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
