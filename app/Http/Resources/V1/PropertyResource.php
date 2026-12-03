<?php

namespace App\Http\Resources\V1;

use App\Models\Property;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Kos untuk aplikasi mobile. Detail (deskripsi, peraturan, tipe kamar) hanya
 * disertakan bila relasi roomTypes sudah dimuat (halaman detail).
 *
 * @mixin Property
 */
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
