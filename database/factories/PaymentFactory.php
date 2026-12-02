<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory data uji untuk Payment.
 *
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'payer_name' => fake()->name(),
            'payment_method' => 'Transfer Bank',
            'amount' => 1200000,
            'transferred_at' => now()->toDateString(),
            'status' => PaymentStatus::Pending,
        ];
    }
}
