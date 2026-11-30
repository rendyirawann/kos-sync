<?php

namespace App\Enums;

/**
 * Di mana sebuah fasilitas boleh dipasang.
 */
enum FacilityScope: string
{
    case Room = 'room';
    case Shared = 'shared';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Room => 'Fasilitas Kamar',
            self::Shared => 'Fasilitas Bersama',
            self::Both => 'Kamar & Bersama',
        };
    }

    /** Boleh dipilih di form tipe kamar. */
    public function forRoom(): bool
    {
        return $this !== self::Shared;
    }

    /** Boleh dipilih di form kos (fasilitas bersama). */
    public function forProperty(): bool
    {
        return $this !== self::Room;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
