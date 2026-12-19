<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Agency;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'is_active' => true,
            'company_id' => null,
            'agency_id' => null,
            'app_authentication_secret' => null,
            'app_authentication_recovery_codes' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Membre du personnel d'une entreprise, avec le rôle donné.
     */
    public function forCompany(Company $company, UserRole $role = UserRole::CompanyAdmin, ?Agency $agency = null): static
    {
        return $this->state(fn (): array => [
            'company_id' => $company->id,
            'agency_id' => $agency?->id,
        ])->afterCreating(fn (User $user) => $user->assignRole($role->value));
    }

    /**
     * Administrateur de la plateforme (sans entreprise).
     */
    public function platformAdmin(): static
    {
        return $this->state(fn (): array => ['company_id' => null])
            ->afterCreating(fn (User $user) => $user->assignRole(UserRole::SuperAdmin->value));
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    /**
     * Compte avec la double authentification déjà configurée.
     */
    public function withTwoFactor(string $secret = 'JBSWY3DPEHPK3PXP'): static
    {
        return $this->state(fn (): array => ['app_authentication_secret' => $secret]);
    }
}
