<?php

namespace App\Policies;

use App\Policies\Concerns\ManagesKos;

/**
 * Otorisasi data RoomType — lihat ManagesKos.
 */
class RoomTypePolicy
{
    use ManagesKos;
}
