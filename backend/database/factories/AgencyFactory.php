<?php

namespace Database\Factories;

use App\Models\Agency;
use App\Models\City;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Agency>
 */
class AgencyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'city_id' => City::factory(),
            'name' => 'Agence '.fake()->streetName(),
            'address' => fake()->streetAddress(),
            'phone' => fake()->numerify('+241 07 ## ## ##'),
            'is_active' => true,
        ];
    }
}
