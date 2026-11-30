<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\RoomStatus;
use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Unit kamar fisik.
 *
 * @property int $id
 * @property int $property_id
 * @property int $room_type_id
 * @property string $code
 * @property string|null $floor
 * @property RoomStatus $status
 * @property int|null $price_override
 * @property string|null $notes
 */
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    protected $fillable = [
        'property_id',
        'room_type_id',
        'code',
        'floor',
        'status',
        'price_override',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => RoomStatus::class,
            'price_override' => 'integer',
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

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Pemesanan yang sedang menahan kamar ini (bila ada).
     *
     * @return HasOne<Booking, $this>
     */
    public function currentBooking(): HasOne
    {
        return $this->hasOne(Booking::class)
            ->whereIn('status', array_map(fn (BookingStatus $s) => $s->value, BookingStatus::holdingRoom()))
            ->latestOfMany();
    }

    /**
     * @param  Builder<Room>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->where('status', RoomStatus::Available->value);
    }

    /** Harga sewa per bulan efektif (override per kamar atau harga tipe). */
    public function monthlyPrice(): int
    {
        return $this->price_override ?? $this->roomType->price_monthly;
    }

    public function isAvailable(): bool
    {
        return $this->status === RoomStatus::Available;
    }
}
