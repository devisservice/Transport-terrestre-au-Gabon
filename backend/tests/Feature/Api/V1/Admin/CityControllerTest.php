<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CityControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_adds_a_city(): void
    {
        Sanctum::actingAs(User::factory()->platformAdmin()->create());

        $this->postJson(route('api.v1.admin.cities.store'), ['name' => 'Ntoum', 'province' => 'Estuaire'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Ntoum');

        $this->assertDatabaseHas('cities', ['name' => 'Ntoum']);
    }

    public function test_company_admin_cannot_add_a_city_and_gets_403(): void
    {
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::CompanyAdmin));

        $this->postJson(route('api.v1.admin.cities.store'), ['name' => 'Ntoum'])->assertForbidden();
    }
}
