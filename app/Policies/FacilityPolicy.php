<?php

namespace App\Policies;

use App\Policies\Concerns\ManagesKos;

/**
 * Otorisasi data Facility — lihat ManagesKos.
 */
class FacilityPolicy
{
    use ManagesKos;
}
