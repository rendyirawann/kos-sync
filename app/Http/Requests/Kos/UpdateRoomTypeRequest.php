<?php

namespace App\Http\Requests\Kos;

/**
 * Validasi ubah tipe kamar.
 */
class UpdateRoomTypeRequest extends StoreRoomTypeRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('room_type')) ?? false;
    }
}
