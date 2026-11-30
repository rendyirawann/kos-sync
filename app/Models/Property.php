<?php

namespace App\Models;

use App\Enums\PropertyGender;
use App\Enums\RoomStatus;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

/**
 * Properti kos milik pemilik (Kos A, Kos B, ...).
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property PropertyGender $gender_type
 * @property string|null $tagline
 * @property string|null $description
 * @property string|null $rules
 * @property string $address
 * @property string $city
 * @property string|null $district
 * @property string|null $maps_url
 * @property string|null $whatsapp
 * @property bool $is_published
 * @property int $sort_order
 * @property int|null $available_rooms_count
 * @property int|null $rooms_count
 * @property int|null $room_types_min_price_monthly
 */
class Property extends Model
{
    /** @use HasFactory<PropertyFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'gender_type',
        'tagline',
        'description',
        'rules',
        'address',
        'city',
        'district',
        'maps_url',
        'whatsapp',
        'is_published',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'gender_type' => PropertyGender::class,
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Slug dibuat otomatis dan dijamin unik supaya URL publik stabil.
        static::saving(function (Property $property): void {
            if ($property->slug === null || $property->slug === '') {
                $property->slug = static::uniqueSlug($property->name, $property->id);
            }
        });
    }

    /** Slug unik dari nama, menambahkan sufiks angka bila sudah dipakai. */
    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'kos';
        $slug = $base;
        $i = 2;

        while (static::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    /** @return HasMany<RoomType, $this> */
    public function roomTypes(): HasMany
    {
        return $this->hasMany(RoomType::class)->orderBy('sort_order')->orderBy('price_monthly');
    }

    /** @return HasMany<Room, $this> */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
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

    /**
     * Hanya kos yang dipublikasikan (tampil di landing page).
     *
     * @param  Builder<Property>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * Urutan tampil standar.
     *
     * @param  Builder<Property>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Tambahkan jumlah kamar, kamar tersedia dan harga termurah.
     *
     * @param  Builder<Property>  $query
     */
    public function scopeWithListingStats(Builder $query): void
    {
        $query->withCount([
            'rooms',
            'rooms as available_rooms_count' => fn ($q) => $q->where('status', RoomStatus::Available->value),
        ])->withMin('roomTypes', 'price_monthly');
    }

    /** Foto sampul (gambar urutan pertama) atau null. */
    public function coverUrl(): ?string
    {
        return $this->images->first()?->url;
    }

    /** Alamat lengkap satu baris. */
    public function fullAddress(): string
    {
        return collect([$this->address, $this->district, $this->city])->filter()->implode(', ');
    }
}
