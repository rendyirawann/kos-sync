<?php

namespace App\Http\Resources\V1;

use App\Models\Property;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * Kos untuk aplikasi mobile. Detail (deskripsi, peraturan, tipe kamar) hanya
 * disertakan bila relasi roomTypes sudah dimuat (halaman detail).
 *
 * @mixin Property
 */
#[OA\Schema(
    schema: 'Property',
    description: 'Kos. Field description, rules, maps_url, whatsapp_url, room_types hanya ada di detail.',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'slug', type: 'string', example: 'kos-melati'),
        new OA\Property(property: 'name', type: 'string', example: 'Kos Melati'),
        new OA\Property(property: 'gender', properties: [new OA\Property(property: 'value', type: 'string', example: 'putri'), new OA\Property(property: 'label', type: 'string', example: 'Kos Putri')], type: 'object'),
        new OA\Property(property: 'tagline', type: 'string', nullable: true),
        new OA\Property(property: 'address', type: 'string', example: 'Jl. Melati No. 12'),
        new OA\Property(property: 'district', type: 'string', example: 'Lowokwaru', nullable: true),
        new OA\Property(property: 'city', type: 'string', example: 'Malang'),
        new OA\Property(property: 'full_address', type: 'string'),
        new OA\Property(property: 'cover_url', type: 'string', format: 'uri', nullable: true),
        new OA\Property(property: 'images', type: 'array', items: new OA\Items(ref: '#/components/schemas/Image')),
        new OA\Property(property: 'facilities', type: 'array', items: new OA\Items(ref: '#/components/schemas/Facility')),
        new OA\Property(property: 'min_price', type: 'integer', example: 750000),
        new OA\Property(property: 'rooms_count', type: 'integer', example: 7),
        new OA\Property(property: 'available_rooms', type: 'integer', example: 4),
        new OA\Property(property: 'web_url', type: 'string', format: 'uri'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'rules', type: 'array', items: new OA\Items(type: 'string')),
        new OA\Property(property: 'maps_url', type: 'string', nullable: true),
        new OA\Property(property: 'whatsapp_url', type: 'string', format: 'uri'),
        new OA\Property(property: 'room_types', type: 'array', items: new OA\Items(ref: '#/components/schemas/RoomType')),
    ],
)]
class PropertyResource extends JsonResource
{
    /** @return array<int|string, mixed> key integer berasal dari mergeWhen() untuk bagian detail */
    public function toArray(Request $request): array
    {
        $detail = $this->relationLoaded('roomTypes') && $this->roomTypes->first()?->relationLoaded('availableRooms');

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'gender' => ['value' => $this->gender_type->value, 'label' => $this->gender_type->label()],
            'tagline' => $this->tagline,
            'address' => $this->address,
            'district' => $this->district,
            'city' => $this->city,
            'full_address' => $this->fullAddress(),
            'cover_url' => $this->coverUrl(),
            'images' => ImageResource::collection($this->whenLoaded('images')),
            'facilities' => FacilityResource::collection($this->whenLoaded('facilities')),
            'min_price' => (int) ($this->room_types_min_price_monthly ?? $this->roomTypes->min('price_monthly') ?? 0),
            'rooms_count' => (int) ($this->rooms_count ?? 0),
            'available_rooms' => (int) ($this->available_rooms_count ?? 0),
            'web_url' => route('kos.show', $this->slug),
            $this->mergeWhen($detail, fn () => [
                'description' => $this->description,
                'rules' => array_values(array_filter(preg_split('/\R+/', (string) $this->rules) ?: [])),
                'maps_url' => $this->maps_url,
                'whatsapp_url' => WhatsApp::link(WhatsApp::ownerNumber($this->resource), 'Halo, saya ingin bertanya tentang kamar di '.$this->name.'.'),
                'room_types' => RoomTypeResource::collection($this->roomTypes),
            ]),
        ];
    }
}
