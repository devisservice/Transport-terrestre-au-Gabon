<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\UserRole;
use App\Models\Agency;
use App\Models\City;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AgencyControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_supervisor_creates_an_agency_in_their_own_company(): void
    {
        $company = Company::factory()->create();
        $city = City::factory()->create();
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->postJson(route('api.v1.admin.agencies.store'), ['name' => 'Agence PK8', 'city_id' => $city->id])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Agence PK8')
            ->assertJsonPath('data.city.id', $city->id);

        $this->assertDatabaseHas('agencies', ['name' => 'Agence PK8', 'company_id' => $company->id, 'is_active' => true]);
    }

    public function test_agent_cannot_create_an_agency_and_gets_403(): void
    {
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::AgencyAgent));

        $this->postJson(route('api.v1.admin.agencies.store'), ['name' => 'Agence PK8', 'city_id' => City::factory()->create()->id])
            ->assertForbidden();
    }

    public function test_staff_cannot_choose_another_company_with_422(): void
    {
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::CompanyAdmin));

        $this->postJson(route('api.v1.admin.agencies.store'), [
            'name' => 'Agence PK8',
            'city_id' => City::factory()->create()->id,
            'company_id' => Company::factory()->create()->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('company_id');
    }

    public function test_platform_admin_must_name_the_company_when_creating(): void
    {
        $company = Company::factory()->create();
        $city = City::factory()->create();
        Sanctum::actingAs(User::factory()->platformAdmin()->create());

        $this->postJson(route('api.v1.admin.agencies.store'), ['name' => 'Agence PK8', 'city_id' => $city->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['company_id' => 'Le champ entreprise est obligatoire.']);

        $this->postJson(route('api.v1.admin.agencies.store'), ['name' => 'Agence PK8', 'city_id' => $city->id, 'company_id' => $company->id])
            ->assertCreated();

        $this->assertDatabaseHas('agencies', ['name' => 'Agence PK8', 'company_id' => $company->id]);
    }

    public function test_missing_fields_return_french_messages(): void
    {
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::CompanyAdmin));

        $this->postJson(route('api.v1.admin.agencies.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name' => 'Le champ nom est obligatoire.',
                'city_id' => 'Le champ ville est obligatoire.',
            ]);
    }

    public function test_deactivates_an_agency(): void
    {
        $company = Company::factory()->create();
        $agency = Agency::factory()->for($company)->create();
        Sanctum::actingAs($this->staff($company, UserRole::CompanyAdmin));

        $this->patchJson(route('api.v1.admin.agencies.update', $agency), ['is_active' => false])->assertOk();

        $this->assertFalse($agency->fresh()->is_active);
    }

    public function test_updating_another_company_agency_returns_404(): void
    {
        $agency = Agency::factory()->create();
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::CompanyAdmin));

        $this->patchJson(route('api.v1.admin.agencies.update', $agency), ['name' => 'Piratée'])->assertNotFound();

        $this->assertNotSame('Piratée', $agency->fresh()->name);
    }

    public function test_index_lists_only_the_user_company_agencies(): void
    {
        $company = Company::factory()->create();
        $own = Agency::factory()->for($company)->create();
        Agency::factory()->create();
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->getJson(route('api.v1.admin.agencies.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
    }
}
