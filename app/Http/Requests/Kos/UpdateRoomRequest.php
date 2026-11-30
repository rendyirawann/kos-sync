<?php

namespace App\Http\Requests\Kos;

/**
 * Validasi ubah unit kamar.
 */
class UpdateRoomRequest extends StoreRoomRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('room')) ?? false;
    }
}
