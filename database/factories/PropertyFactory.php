<?php

namespace Database\Factories;

use App\Enums\PropertyGender;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory data uji untuk Property.
 *
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    protected $model = Property::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'Kos '.fake()->unique()->firstName(),
            'gender_type' => PropertyGender::Mixed,
            'tagline' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'is_published' => true,
            'sort_order' => 0,
        ];
    }
}
