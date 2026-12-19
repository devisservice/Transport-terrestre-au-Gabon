<?php

namespace Database\Factories;

use App\Models\City;
use App\Models\Company;
use App\Models\TransportLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransportLine>
 */
class TransportLineFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'origin_city_id' => City::factory(),
            'destination_city_id' => City::factory(),
            'distance_km' => fake()->numberBetween(50, 800),
            'estimated_duration_minutes' => fake()->numberBetween(60, 720),
            'base_price' => fake()->randomElement([5000, 10000, 15000, 20000, 25000]),
            'vip_price' => null,
            'is_active' => true,
        ];
    }
}
