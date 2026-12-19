<?php

namespace Database\Factories;

use App\Enums\DepartureStatus;
use App\Models\Departure;
use App\Models\TransportLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Departure>
 */
class DepartureFactory extends Factory
{
    /**
     * Par défaut, le départ appartient à la même entreprise que sa ligne.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'transport_line_id' => TransportLine::factory(),
            'company_id' => fn (array $attributes): int => TransportLine::withoutGlobalScopes()->findOrFail($attributes['transport_line_id'])->company_id,
            'departs_at' => now()->addDays(fake()->numberBetween(1, 10))->setTime(fake()->numberBetween(5, 18), 0),
            'price' => fn (array $attributes): int => TransportLine::withoutGlobalScopes()->findOrFail($attributes['transport_line_id'])->base_price,
            'seat_count' => 30,
            'status' => DepartureStatus::Scheduled,
        ];
    }

    /**
     * Départ dont la vente est déjà close (trop proche de l'heure de départ).
     */
    public function closedForSale(): static
    {
        return $this->state(fn (): array => ['departs_at' => now()->addMinutes(5)]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'status' => DepartureStatus::Cancelled,
            'cancelled_at' => now(),
        ]);
    }
}
