<?php

namespace App\Models;

use App\Enums\RoomStatus;
use Database\Factories\RoomTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Tipe kamar di sebuah kos: harga, ukuran, kapasitas, fasilitas dan foto.
 *
 * @property int $id
 * @property int $property_id
 * @property string $name
 * @property string|null $description
 * @property string|null $size
 * @property int $capacity
 * @property int $price_monthly
 * @property int $deposit
 * @property int $sort_order
 * @property int|null $rooms_count
 * @property int|null $available_rooms_count
 */
class RoomType extends Model
{
    /** @use HasFactory<RoomTypeFactory> */
    use HasFactory;

    protected $fillable = [
        'property_id',
        'name',
        'description',
        'size',
        'capacity',
        'price_monthly',
        'deposit',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'price_monthly' => 'integer',
            'deposit' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<Property, $this> */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /** @return HasMany<Room, $this> */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class)->orderBy('code');
    }

    /** @return HasMany<Room, $this> */
    public function availableRooms(): HasMany
    {
        return $this->hasMany(Room::class)->where('status', RoomStatus::Available->value)->orderBy('code');
    }

    /** @return BelongsToMany<Facility, $this> */
    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class)->orderBy('sort_order')->orderBy('name');
    }

    /** @return MorphMany<Image, $this> */
    public function images(): MorphMany
    {
        return $this->morphMany(Image::class, 'imageable')->orderBy('sort_order')->orderBy('id');
    }

    /** Foto sampul tipe kamar atau null. */
    public function coverUrl(): ?string
    {
        return $this->images->first()?->url;
    }
}
