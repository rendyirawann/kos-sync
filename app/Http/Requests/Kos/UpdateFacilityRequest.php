<?php

namespace App\Http\Requests\Kos;

/**
 * Validasi ubah fasilitas (aturan sama dengan tambah; unique mengabaikan data ini).
 */
class UpdateFacilityRequest extends StoreFacilityRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('facility')) ?? false;
    }
}
