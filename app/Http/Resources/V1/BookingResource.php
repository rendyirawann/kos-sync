<?php

namespace App\Http\Resources\V1;

use App\Models\Booking;
use App\Models\Payment;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * Pesanan dari sudut pandang penyewa (tanpa IP, tanpa catatan internal kecuali yang relevan).
 *
 * @mixin Booking
 */
#[OA\Schema(
    schema: 'Booking',
    description: 'Pesanan dari sisi penyewa',
    properties: [
        new OA\Property(property: 'code', type: 'string', example: 'KS-261201-AB12C'),
        new OA\Property(property: 'status', properties: [
            new OA\Property(property: 'value', type: 'string', enum: ['pending', 'awaiting_payment', 'payment_review', 'active', 'completed', 'rejected', 'cancelled', 'expired']),
            new OA\Property(property: 'label', type: 'string', example: 'Menunggu Konfirmasi'),
            new OA\Property(property: 'hint', type: 'string'),
            new OA\Property(property: 'color', type: 'string', example: 'warning'),
        ], type: 'object'),
        new OA\Property(property: 'property', properties: [
            new OA\Property(property: 'name', type: 'string'),
            new OA\Property(property: 'slug', type: 'string'),
            new OA\Property(property: 'address', type: 'string'),
        ], type: 'object'),
        new OA\Property(property: 'room', properties: [new OA\Property(property: 'code', type: 'string', example: 'A-01')], type: 'object'),
        new OA\Property(property: 'room_type', properties: [new OA\Property(property: 'name', type: 'string')], type: 'object'),
        new OA\Property(property: 'customer_name', type: 'string'),
        new OA\Property(property: 'customer_phone', type: 'string', example: '6281234567890'),
        new OA\Property(property: 'start_date', type: 'string', format: 'date'),
        new OA\Property(property: 'end_date', type: 'string', format: 'date'),
        new OA\Property(property: 'duration_months', type: 'integer', example: 6),
        new OA\Property(property: 'monthly_price', type: 'integer', example: 750000),
        new OA\Property(property: 'deposit', type: 'integer', example: 200000),
        new OA\Property(property: 'total_amount', type: 'integer', example: 4700000),
        new OA\Property(property: 'payment_due_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'accepts_payment', description: 'true = boleh kirim bukti bayar sekarang', type: 'boolean'),
        new OA\Property(property: 'owner_note', type: 'string', nullable: true),
        new OA\Property(property: 'latest_payment', type: 'object', nullable: true),
        new OA\Property(property: 'invoices', type: 'array', items: new OA\Items(ref: '#/components/schemas/Invoice')),
        new OA\Property(property: 'whatsapp_url', description: 'Link wa.me ke pemilik (hanya saat pending)', type: 'string', nullable: true),
        new OA\Property(property: 'web_url', description: 'Signed URL halaman status di web', type: 'string', format: 'uri'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ],
)]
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
