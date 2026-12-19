<?php

namespace Database\Factories;

use App\Enums\BookingChannel;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Departure;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'departure_id' => Departure::factory(),
            'company_id' => fn (array $attributes): int => Departure::withoutGlobalScopes()->findOrFail($attributes['departure_id'])->company_id,
            'customer_id' => Customer::factory(),
            'reference' => Str::upper(Str::random(8)),
            'channel' => BookingChannel::Online,
            'status' => BookingStatus::Confirmed,
            'total_amount' => 10000,
            'confirmed_at' => now(),
        ];
    }

    /**
     * Réservation en ligne en attente de paiement, siège bloqué jusqu'à expiration.
     */
    public function pendingPayment(): static
    {
        return $this->state(fn (): array => [
            'status' => BookingStatus::PendingPayment,
            'confirmed_at' => null,
            'expires_at' => now()->addMinutes(15),
        ]);
    }
}
