<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;

/**
 * Tagihan sewa bulanan untuk satu periode.
 *
 * @property int $id
 * @property string $number
 * @property int $booking_id
 * @property int $property_id
 * @property int $room_id
 * @property CarbonInterface $period_start
 * @property CarbonInterface $period_end
 * @property CarbonInterface $due_date
 * @property int $amount
 * @property InvoiceStatus $status
 * @property CarbonInterface|null $paid_at
 * @property string|null $paid_via
 * @property int $reminder_count
 * @property CarbonInterface|null $last_reminded_at
 * @property string|null $last_reminder_channels
 * @property string|null $notes
 */
class Invoice extends Model
{
    /** Masa berlaku link tagihan untuk penghuni (hari). */
    public const LINK_DAYS = 45;

    protected $fillable = [
        'number',
        'booking_id',
        'property_id',
        'room_id',
        'period_start',
        'period_end',
        'due_date',
        'amount',
        'status',
        'paid_at',
        'paid_via',
        'reminder_count',
        'last_reminded_at',
        'last_reminder_channels',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'period_start' => 'date',
            'period_end' => 'date',
            'due_date' => 'date',
            'amount' => 'integer',
            'paid_at' => 'datetime',
            'reminder_count' => 'integer',
            'last_reminded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<Property, $this> */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    /**
     * Tagihan yang masih harus dibayar.
     *
     * @param  Builder<Invoice>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::PaymentReview->value]);
    }

    /**
     * Tagihan belum dibayar yang sudah lewat jatuh tempo.
     *
     * @param  Builder<Invoice>  $query
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->where('status', InvoiceStatus::Unpaid->value)->whereDate('due_date', '<', today());
    }

    public function isOverdue(): bool
    {
        return $this->status === InvoiceStatus::Unpaid && $this->due_date->isBefore(today());
    }

    /** Selisih hari ke jatuh tempo (negatif = terlambat). */
    public function daysUntilDue(): int
    {
        return (int) today()->diffInDays($this->due_date, false);
    }

    /**
     * Label & warna yang ditampilkan (termasuk status turunan "Terlambat").
     *
     * @return array{label: string, tone: string}
     */
    public function displayStatus(): array
    {
        return match (true) {
            $this->isOverdue() => ['label' => 'Terlambat ' . abs($this->daysUntilDue()) . ' hari', 'tone' => 'rose'],
            $this->status === InvoiceStatus::Unpaid && $this->daysUntilDue() <= 3 => ['label' => $this->daysUntilDue() === 0 ? 'Jatuh tempo hari ini' : 'Jatuh tempo ' . $this->daysUntilDue() . ' hari lagi', 'tone' => 'amber'],
            $this->status === InvoiceStatus::Unpaid => ['label' => 'Belum Bayar', 'tone' => 'slate'],
            $this->status === InvoiceStatus::PaymentReview => ['label' => 'Bukti Dicek', 'tone' => 'sky'],
            $this->status === InvoiceStatus::Paid => ['label' => 'Lunas', 'tone' => 'emerald'],
            default => ['label' => $this->status->label(), 'tone' => 'slate'],
        };
    }

    /** Label periode, mis. "Januari 2027". */
    public function periodLabel(): string
    {
        return $this->period_start->translatedFormat('F Y');
    }

    /** Link bertanda tangan untuk penghuni membayar/mengunggah bukti. */
    public function payUrl(): string
    {
        return URL::temporarySignedRoute('invoice.show', now()->addDays(self::LINK_DAYS), ['invoice' => $this->number]);
    }

    /** Link signed untuk POST form pembayaran tagihan. */
    public function paymentFormUrl(): string
    {
        return URL::temporarySignedRoute('invoice.payment.store', now()->addDays(self::LINK_DAYS), ['invoice' => $this->number]);
    }
}
