<?php

namespace App\Http\Resources\V1;

use App\Models\Image;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * Foto galeri (URL publik + kredit/caption).
 *
 * @mixin Image
 */
#[OA\Schema(
    schema: 'Image',
    properties: [
        new OA\Property(property: 'url', type: 'string', format: 'uri'),
        new OA\Property(property: 'caption', type: 'string', nullable: true),
    ],
)]
class ImageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ['url' => $this->url, 'caption' => $this->caption];
    }
}
