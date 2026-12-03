<?php

namespace App\Http\Resources\V1;

use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Tipe kamar beserta unit kamar yang masih tersedia.
 *
 * @mixin RoomType
 */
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
