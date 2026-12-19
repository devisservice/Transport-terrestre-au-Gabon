<?php

namespace Database\Factories;

use App\Enums\RefundReason;
use App\Enums\RefundStatus;
use App\Models\Booking;
use App\Models\Refund;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Refund>
 */
class RefundFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'company_id' => fn (array $attributes): int => Booking::withoutGlobalScopes()->findOrFail($attributes['booking_id'])->company_id,
            'amount' => 9000,
            'fee_amount' => 1000,
            'reason' => RefundReason::CustomerCancellation,
            'status' => RefundStatus::Pending,
        ];
    }
}
