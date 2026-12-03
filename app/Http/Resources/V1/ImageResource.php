<?php

namespace App\Http\Resources\V1;

use App\Models\Image;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Foto galeri (URL publik + kredit/caption).
 *
 * @mixin Image
 */
class ImageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ['url' => $this->url, 'caption' => $this->caption];
    }
}
