<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\UserRole;
use App\Models\City;
use App\Models\Company;
use App\Models\TransportLine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransportLineControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_line_with_its_cities(): void
    {
        $company = Company::factory()->create();
        [$origin, $destination] = City::factory()->count(2)->create();
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->postJson(route('api.v1.admin.transport-lines.store'), [
            'origin_city_id' => $origin->id,
            'destination_city_id' => $destination->id,
            'estimated_duration_minutes' => 240,
            'base_price' => 10000,
        ])->assertCreated()
            ->assertJsonPath('data.origin.id', $origin->id)
            ->assertJsonPath('data.destination.id', $destination->id)
            ->assertJsonPath('data.base_price', 10000);

        $this->assertDatabaseHas('transport_lines', ['company_id' => $company->id, 'origin_city_id' => $origin->id]);
    }

    public function test_rejects_a_line_whose_origin_equals_destination(): void
    {
        $city = City::factory()->create();
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::Supervisor));

        $this->postJson(route('api.v1.admin.transport-lines.store'), [
            'origin_city_id' => $city->id,
            'destination_city_id' => $city->id,
            'estimated_duration_minutes' => 240,
            'base_price' => 10000,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['destination_city_id' => 'La ville d\'arrivée doit être différente de la ville de départ.']);
    }

    public function test_rejects_a_duplicate_line_in_the_same_company_but_allows_it_elsewhere(): void
    {
        $company = Company::factory()->create();
        $existing = TransportLine::factory()->for($company)->create();
        $payload = [
            'origin_city_id' => $existing->origin_city_id,
            'destination_city_id' => $existing->destination_city_id,
            'estimated_duration_minutes' => 240,
            'base_price' => 10000,
        ];

        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));
        $this->postJson(route('api.v1.admin.transport-lines.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['destination_city_id' => 'Votre entreprise exploite déjà cette ligne.']);

        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::Supervisor));
        $this->postJson(route('api.v1.admin.transport-lines.store'), $payload)->assertCreated();
    }

    public function test_updates_the_base_price(): void
    {
        $company = Company::factory()->create();
        $line = TransportLine::factory()->for($company)->create(['base_price' => 10000]);
        Sanctum::actingAs($this->staff($company, UserRole::CompanyAdmin));

        $this->patchJson(route('api.v1.admin.transport-lines.update', $line), ['base_price' => 12000])
            ->assertOk()
            ->assertJsonPath('data.base_price', 12000);
    }
}
