<?php

namespace App\Models;

use App\Enums\FacilityScope;
use Database\Factories\FacilityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Master fasilitas yang bisa dipasang ke kos (bersama) atau tipe kamar.
 *
 * @property int $id
 * @property string $name
 * @property string $icon
 * @property FacilityScope $scope
 * @property int $sort_order
 */
class Facility extends Model
{
    /** @use HasFactory<FacilityFactory> */
    use HasFactory;

    /** Ikon yang tersedia (lihat resources/views/components/facility-icon.blade.php). */
    public const ICONS = [
        'check' => 'Umum',
        'wifi' => 'WiFi',
        'ac' => 'AC / Kipas',
        'bed' => 'Kasur',
        'bath' => 'Kamar Mandi',
        'wardrobe' => 'Lemari',
        'desk' => 'Meja',
        'tv' => 'TV',
        'kitchen' => 'Dapur',
        'laundry' => 'Laundry',
        'parking' => 'Parkir',
        'security' => 'Keamanan / CCTV',
        'water' => 'Air / Water Heater',
        'bolt' => 'Listrik',
    ];

    protected $fillable = ['name', 'icon', 'scope', 'sort_order'];

    protected function casts(): array
    {
        return [
            'scope' => FacilityScope::class,
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsToMany<Property, $this> */
    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class);
    }

    /** @return BelongsToMany<RoomType, $this> */
    public function roomTypes(): BelongsToMany
    {
        return $this->belongsToMany(RoomType::class);
    }

    /**
     * Urutan tampil standar.
     *
     * @param  Builder<Facility>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Fasilitas yang boleh dipilih untuk tipe kamar.
     *
     * @param  Builder<Facility>  $query
     */
    public function scopeForRoom(Builder $query): void
    {
        $query->whereIn('scope', [FacilityScope::Room->value, FacilityScope::Both->value]);
    }

    /**
     * Fasilitas yang boleh dipilih untuk kos (fasilitas bersama).
     *
     * @param  Builder<Facility>  $query
     */
    public function scopeForProperty(Builder $query): void
    {
        $query->whereIn('scope', [FacilityScope::Shared->value, FacilityScope::Both->value]);
    }
}
