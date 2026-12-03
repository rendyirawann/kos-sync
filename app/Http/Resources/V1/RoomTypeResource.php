<?php

namespace App\Http\Resources\V1;

use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * Tipe kamar beserta unit kamar yang masih tersedia.
 *
 * @mixin RoomType
 */
#[OA\Schema(
    schema: 'RoomType',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 3),
        new OA\Property(property: 'name', type: 'string', example: 'Kamar Standar'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'size', type: 'string', example: '3x3 m', nullable: true),
        new OA\Property(property: 'capacity', type: 'integer', example: 1),
        new OA\Property(property: 'price_monthly', type: 'integer', example: 750000),
        new OA\Property(property: 'deposit', type: 'integer', example: 200000),
        new OA\Property(property: 'rooms_count', type: 'integer', example: 4),
        new OA\Property(property: 'facilities', type: 'array', items: new OA\Items(ref: '#/components/schemas/Facility')),
        new OA\Property(property: 'images', type: 'array', items: new OA\Items(ref: '#/components/schemas/Image')),
        new OA\Property(
            property: 'available_rooms',
            description: 'Kamar kosong yang bisa dipilih saat mengajukan sewa (room_id)',
            type: 'array',
            items: new OA\Items(properties: [
                new OA\Property(property: 'id', type: 'integer', example: 12),
                new OA\Property(property: 'code', type: 'string', example: 'A-01'),
                new OA\Property(property: 'floor', type: 'integer', nullable: true),
                new OA\Property(property: 'price_monthly', type: 'integer', example: 750000),
            ], type: 'object'),
        ),
    ],
)]
class RoomTypeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'size' => $this->size,
            'capacity' => $this->capacity,
            'price_monthly' => $this->price_monthly,
            'deposit' => $this->deposit,
            'rooms_count' => (int) ($this->rooms_count ?? 0),
            'facilities' => FacilityResource::collection($this->whenLoaded('facilities')),
            'images' => ImageResource::collection($this->whenLoaded('images')),
            'available_rooms' => $this->whenLoaded('availableRooms', fn () => $this->availableRooms->map(fn (Room $room) => [
                'id' => $room->id,
                'code' => $room->code,
                'floor' => $room->floor,
                'price_monthly' => $room->price_override ?? $this->price_monthly,
            ])->values()),
        ];
    }
}
