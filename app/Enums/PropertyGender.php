<?php

namespace App\Enums;

/**
 * Peruntukan penghuni sebuah kos.
 */
enum PropertyGender: string
{
    case Male = 'putra';
    case Female = 'putri';
    case Mixed = 'campur';

    /** Label yang ditampilkan ke pengguna. */
    public function label(): string
    {
        return match ($this) {
            self::Male => 'Kos Putra',
            self::Female => 'Kos Putri',
            self::Mixed => 'Kos Campur',
        };
    }

    /**
     * Pasangan nilai => label untuk elemen <select>.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
