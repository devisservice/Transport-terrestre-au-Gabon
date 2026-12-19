<?php

namespace Database\Factories;

use App\Enums\PassengerType;
use App\Enums\TicketStatus;
use App\Models\Booking;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Le billet hérite de l'entreprise et du départ de sa réservation.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'company_id' => fn (array $attributes): int => Booking::withoutGlobalScopes()->findOrFail($attributes['booking_id'])->company_id,
            'departure_id' => fn (array $attributes): int => Booking::withoutGlobalScopes()->findOrFail($attributes['booking_id'])->departure_id,
            'code' => Str::random(32),
            'seat_number' => fake()->unique()->numberBetween(1, 30),
            'passenger_first_name' => fake()->firstName(),
            'passenger_last_name' => fake()->lastName(),
            'passenger_type' => PassengerType::Adult,
            'price' => 10000,
            'status' => TicketStatus::Valid,
        ];
    }
}
