<?php

namespace Database\Factories;

use App\Enums\RoomStatus;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory data uji untuk Room.
 *
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'room_type_id' => RoomType::factory(),
            'property_id' => fn (array $attributes) => RoomType::query()->find($attributes['room_type_id'])?->property_id,
            'code' => strtoupper(fake()->unique()->bothify('?-##')),
            'floor' => '1',
            'status' => RoomStatus::Available,
        ];
    }
}
