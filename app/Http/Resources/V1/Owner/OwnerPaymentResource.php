<?php

namespace App\Http\Resources\V1\Owner;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Bukti pembayaran untuk pemilik. File bukti tidak pernah diberi URL publik;
 * aplikasi mengunduhnya lewat endpoint ber-token (`proof_url`).
 *
 * @mixin Payment
 */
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
