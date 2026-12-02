<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Factory data uji untuk Booking.
 *
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'code' => 'KS-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
            'room_id' => Room::factory(),
            'property_id' => fn (array $attributes) => Room::query()->find($attributes['room_id'])?->property_id,
            'room_type_id' => fn (array $attributes) => Room::query()->find($attributes['room_id'])?->room_type_id,
            'customer_name' => fake()->name(),
            'customer_phone' => '628'.fake()->numerify('##########'),
            'customer_email' => fake()->unique()->safeEmail(),
            'start_date' => now()->addWeek()->toDateString(),
            'duration_months' => 3,
            'monthly_price' => 1000000,
            'deposit' => 200000,
            'total_amount' => 1200000,
            'status' => BookingStatus::Pending,
        ];
    }
}
