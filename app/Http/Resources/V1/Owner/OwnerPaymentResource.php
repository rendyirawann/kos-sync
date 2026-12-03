<?php

namespace App\Http\Resources\V1\Owner;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * Bukti pembayaran untuk pemilik. File bukti tidak pernah diberi URL publik;
 * aplikasi mengunduhnya lewat endpoint ber-token (`proof_url`).
 *
 * @mixin Payment
 */
#[OA\Schema(
    schema: 'OwnerPayment',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 9),
        new OA\Property(property: 'payer_name', type: 'string'),
        new OA\Property(property: 'method', type: 'string', example: 'Transfer Bank'),
        new OA\Property(property: 'amount', type: 'integer', example: 950000),
        new OA\Property(property: 'transferred_at', type: 'string', format: 'date'),
        new OA\Property(property: 'notes', type: 'string', nullable: true),
        new OA\Property(property: 'status', properties: [new OA\Property(property: 'value', type: 'string', example: 'pending'), new OA\Property(property: 'label', type: 'string', example: 'Menunggu Verifikasi'), new OA\Property(property: 'color', type: 'string', example: 'warning')], type: 'object'),
        new OA\Property(property: 'is_pending', type: 'boolean'),
        new OA\Property(property: 'review_notes', type: 'string', nullable: true),
        new OA\Property(property: 'reviewed_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'invoice_number', description: 'Terisi bila pembayaran tagihan bulanan', type: 'string', nullable: true),
        new OA\Property(property: 'proof_url', description: 'GET dengan token pemilik', type: 'string', format: 'uri', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ],
)]
class OwnerPaymentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'payer_name' => $this->payer_name,
            'method' => $this->payment_method,
            'amount' => $this->amount,
            'transferred_at' => $this->transferred_at->toDateString(),
            'notes' => $this->notes,
            'status' => ['value' => $this->status->value, 'label' => $this->status->label(), 'color' => $this->status->color()],
            'is_pending' => $this->status === PaymentStatus::Pending,
            'review_notes' => $this->review_notes,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'invoice_number' => $this->relationLoaded('invoice') ? $this->invoice?->number : null,
            'proof_url' => $this->proof_path ? route('api.v1.owner.payments.proof', $this->resource) : null,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
