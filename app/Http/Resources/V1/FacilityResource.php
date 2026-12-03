<?php

namespace App\Http\Resources\V1;

use App\Models\Facility;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * Fasilitas (nama + kunci ikon).
 *
 * @mixin Facility
 */
#[OA\Schema(
    schema: 'Facility',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'WiFi'),
        new OA\Property(property: 'icon', description: 'Nama ikon Lucide', type: 'string', example: 'wifi'),
    ],
)]
class FacilityResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'icon' => $this->icon];
    }
}
