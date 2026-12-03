<?php

namespace App\Http\Resources\V1;

use App\Models\Facility;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Fasilitas (nama + kunci ikon).
 *
 * @mixin Facility
 */
class FacilityResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'icon' => $this->icon];
    }
}
