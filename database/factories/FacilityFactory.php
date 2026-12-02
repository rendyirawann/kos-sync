<?php

namespace Database\Factories;

use App\Enums\FacilityScope;
use App\Models\Facility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory data uji untuk Facility.
 *
 * @extends Factory<Facility>
 */
class FacilityFactory extends Factory
{
    protected $model = Facility::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'icon' => 'check',
            'scope' => FacilityScope::Both,
            'sort_order' => 0,
        ];
    }
}
