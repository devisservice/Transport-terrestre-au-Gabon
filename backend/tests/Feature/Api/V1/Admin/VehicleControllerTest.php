<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Models\Company;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VehicleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_an_active_vehicle_with_a_normalised_registration(): void
    {
        $company = Company::factory()->create();
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->postJson(route('api.v1.admin.vehicles.store'), [
            'registration_number' => '  g-1234-ab ',
            'seat_count' => 50,
            'vehicle_class' => 'standard',
        ])->assertCreated()
            ->assertJsonPath('data.registration_number', 'G-1234-AB')
            ->assertJsonPath('data.status', VehicleStatus::Active->value);

        $this->assertDatabaseHas('vehicles', ['company_id' => $company->id, 'registration_number' => 'G-1234-AB']);
    }

    public function test_rejects_a_registration_already_in_the_fleet(): void
    {
        $company = Company::factory()->create();
        Vehicle::factory()->for($company)->create(['registration_number' => 'G-1234-AB']);
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->postJson(route('api.v1.admin.vehicles.store'), [
            'registration_number' => 'G-1234-AB',
            'seat_count' => 50,
            'vehicle_class' => 'standard',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['registration_number' => 'Un véhicule avec cette immatriculation existe déjà dans votre flotte.']);
    }

    public function test_puts_a_vehicle_in_maintenance(): void
    {
        $company = Company::factory()->create();
        $vehicle = Vehicle::factory()->for($company)->create();
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->patchJson(route('api.v1.admin.vehicles.update', $vehicle), ['status' => 'maintenance'])
            ->assertOk()
            ->assertJsonPath('data.status_label', 'En maintenance');
    }

    public function test_another_company_vehicle_returns_404(): void
    {
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::Supervisor));

        $this->getJson(route('api.v1.admin.vehicles.show', Vehicle::factory()->create()))->assertNotFound();
    }
}
