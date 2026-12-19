<?php

namespace Tests;

use App\Enums\UserRole;
use App\Models\Agency;
use App\Models\Company;
use App\Models\Departure;
use App\Models\TransportLine;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Les rôles et permissions sont recréés avant chaque test utilisant RefreshDatabase.
     */
    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    /**
     * Membre du personnel d'une entreprise avec le rôle donné (agent rattaché à une agence).
     */
    protected function staff(Company $company, UserRole $role = UserRole::CompanyAdmin): User
    {
        $agency = $role === UserRole::AgencyAgent ? Agency::factory()->for($company)->create() : null;

        return User::factory()->forCompany($company, $role, $agency)->create();
    }

    /**
     * Départ ouvert à la vente appartenant à l'entreprise donnée.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function departureFor(Company $company, array $attributes = []): Departure
    {
        $line = TransportLine::factory()->for($company)->create(['base_price' => 10000]);

        return Departure::factory()->for($line)->create(array_merge([
            'company_id' => $company->id,
            'price' => 10000,
            'seat_count' => 30,
        ], $attributes));
    }
}
