<?php

namespace Database\Factories;

use App\Enums\VehicleClass;
use App\Enums\VehicleStatus;
use App\Models\Company;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'registration_number' => fake()->unique()->bothify('G-####-??'),
            'brand' => fake()->randomElement(['Toyota', 'Mercedes-Benz', 'Yutong', 'Higer']),
            'model' => fake()->randomElement(['Coaster', 'Sprinter', 'ZK6122', 'KLQ6129']),
            'seat_count' => fake()->randomElement([18, 30, 50, 70]),
            'vehicle_class' => VehicleClass::Standard,
            'status' => VehicleStatus::Active,
        ];
    }
}
