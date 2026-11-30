<?php

namespace App\Enums;

/**
 * Status ketersediaan unit kamar.
 *
 * Hanya kamar berstatus Available yang tampil sebagai "tersedia" di landing
 * page dan bisa diajukan sewa.
 */
enum RoomStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Occupied = 'occupied';
    case Maintenance = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::Reserved => 'Dipesan',
            self::Occupied => 'Terisi',
            self::Maintenance => 'Perbaikan',
        };
    }

    /** Warna badge Bootstrap/Metronic. */
    public function color(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Reserved => 'warning',
            self::Occupied => 'primary',
            self::Maintenance => 'secondary',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
