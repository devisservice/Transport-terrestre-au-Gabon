<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'company_id' => fn (array $attributes): int => Booking::withoutGlobalScopes()->findOrFail($attributes['booking_id'])->company_id,
            'method' => PaymentMethod::Cash,
            'status' => PaymentStatus::Succeeded,
            'amount' => 10000,
            'paid_at' => now(),
        ];
    }
}
