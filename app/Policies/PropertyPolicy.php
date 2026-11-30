<?php

namespace App\Policies;

use App\Policies\Concerns\ManagesKos;

/**
 * Otorisasi data Property — lihat ManagesKos.
 */
class PropertyPolicy
{
    use ManagesKos;
}
