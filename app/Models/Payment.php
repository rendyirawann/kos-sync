<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Carbon\CarbonInterface;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Konfirmasi pembayaran dari penyewa. Bukti transfer disimpan di disk privat
 * dan hanya bisa dilihat admin lewat route terotorisasi.
 *
 * @property int $id
 * @property int $booking_id
 * @property int|null $invoice_id
 * @property string $payer_name
 * @property string $payment_method
 * @property int $amount
 * @property CarbonInterface $transferred_at
 * @property string|null $proof_path
 * @property string|null $notes
 * @property PaymentStatus $status
 * @property string|null $reviewed_by
 * @property CarbonInterface|null $reviewed_at
 * @property string|null $review_notes
 * @property CarbonInterface $created_at
 */
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /** Disk penyimpanan bukti transfer (tidak bisa diakses publik). */
    public const PROOF_DISK = 'local';

    protected $fillable = [
        'booking_id',
        'invoice_id',
        'payer_name',
        'payment_method',
        'amount',
        'transferred_at',
        'proof_path',
        'notes',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected $hidden = ['proof_path'];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'transferred_at' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
