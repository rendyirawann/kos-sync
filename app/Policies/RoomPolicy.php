<?php

namespace App\Policies;

use App\Policies\Concerns\ManagesKos;

/**
 * Otorisasi data Room — lihat ManagesKos.
 */
class RoomPolicy
{
    use ManagesKos;
}
