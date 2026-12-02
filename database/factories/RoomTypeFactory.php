<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\RoomType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory data uji untuk RoomType.
 *
 * @extends Factory<RoomType>
 */
class RoomTypeFactory extends Factory
{
    protected $model = RoomType::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'name' => 'Tipe '.fake()->unique()->word(),
            'size' => '3 x 4 m',
            'capacity' => 1,
            'price_monthly' => fake()->numberBetween(5, 20) * 100000,
            'deposit' => 200000,
            'sort_order' => 0,
        ];
    }
}
