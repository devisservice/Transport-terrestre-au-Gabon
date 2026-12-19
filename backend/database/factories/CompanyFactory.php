<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company().' Voyages';

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'legal_name' => $name.' SARL',
            'tax_id' => fake()->numerify('NIF-#########'),
            'rccm' => fake()->numerify('RG LBV 2026B#####'),
            'phone' => fake()->numerify('+241 07 ## ## ##'),
            'email' => fake()->companyEmail(),
            'is_active' => true,
        ];
    }
}
