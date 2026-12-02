<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Carbon\CarbonInterface;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\URL;

/**
 * Pengajuan sewa kamar dari calon penyewa.
 *
 * @property int $id
 * @property string $code
 * @property int $property_id
 * @property int $room_type_id
 * @property int $room_id
 * @property string $customer_name
 * @property string $customer_phone
 * @property string $customer_email
 * @property string|null $customer_gender
 * @property string|null $customer_occupation
 * @property CarbonInterface $start_date
 * @property int $duration_months
 * @property int $monthly_price
 * @property int $deposit
 * @property int $total_amount
 * @property string|null $notes
 * @property BookingStatus $status
 * @property string|null $admin_notes
 * @property CarbonInterface|null $payment_due_at
 * @property CarbonInterface|null $confirmed_at
 * @property CarbonInterface|null $paid_at
 * @property CarbonInterface|null $cancelled_at
 * @property CarbonInterface|null $completed_at
 * @property string|null $ip_address
 * @property CarbonInterface $created_at
 */
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /** Berapa lama link status pesanan untuk penyewa berlaku. */
    public const TRACKING_LINK_DAYS = 60;

    protected $fillable = [
        'code',
        'property_id',
        'room_type_id',
        'room_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'customer_gender',
        'customer_occupation',
        'start_date',
        'duration_months',
        'monthly_price',
        'deposit',
        'total_amount',
        'notes',
        'status',
        'admin_notes',
        'payment_due_at',
        'confirmed_at',
        'paid_at',
        'cancelled_at',
        'completed_at',
        'ip_address',
    ];

    /** IP penyewa tidak ikut diserialisasi ke JSON. */
    protected $hidden = ['ip_address'];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'start_date' => 'date',
            'duration_months' => 'integer',
            'monthly_price' => 'integer',
            'deposit' => 'integer',
            'total_amount' => 'integer',
            'payment_due_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Property, $this> */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /** @return BelongsTo<RoomType, $this> */
    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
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

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->orderBy('period_start');
    }

    /** @return HasOne<Payment, $this> */
    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->whereNull('invoice_id')->latestOfMany();
    }

    /**
     * @param  Builder<Booking>  $query
     */
    public function scopeStatus(Builder $query, BookingStatus $status): void
    {
        $query->where('status', $status->value);
    }

    /**
     * Pencarian bebas berdasarkan kode, nama, telepon atau email (parameter di-binding).
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($term)) . '%';

        $query->where(function (Builder $q) use ($like): void {
            $q->whereRaw('LOWER(code) LIKE ?', [$like])
                ->orWhereRaw('LOWER(customer_name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(customer_email) LIKE ?', [$like])
                ->orWhere('customer_phone', 'like', $like);
        });
    }

    /** Tanggal akhir sewa (perkiraan). */
    public function endDate(): CarbonInterface
    {
        return $this->start_date->copy()->addMonthsNoOverflow($this->duration_months);
    }

    /**
     * Link bertanda tangan (signed URL) ke halaman status pesanan untuk penyewa.
     * Tanpa tanda tangan yang valid, halaman tidak bisa dibuka meski kode diketahui.
     */
    public function trackingUrl(): string
    {
        return URL::temporarySignedRoute(
            'booking.track',
            now()->addDays(self::TRACKING_LINK_DAYS),
            ['booking' => $this->code],
        );
    }

    /** Link signed untuk mengirim form konfirmasi pembayaran. */
    public function paymentUrl(): string
    {
        return URL::temporarySignedRoute(
            'booking.payment.store',
            now()->addDays(self::TRACKING_LINK_DAYS),
            ['booking' => $this->code],
        );
    }
}
