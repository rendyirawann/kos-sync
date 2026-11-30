<?php

namespace App\Http\Requests\Kos;

/**
 * Validasi ubah kos.
 */
class UpdatePropertyRequest extends StorePropertyRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('property')) ?? false;
    }
}
