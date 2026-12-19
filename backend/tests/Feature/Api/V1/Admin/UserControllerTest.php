<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\UserRole;
use App\Models\Agency;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_admin_creates_an_agent_attached_to_an_agency(): void
    {
        $company = Company::factory()->create();
        $agency = Agency::factory()->for($company)->create();
        Sanctum::actingAs($this->staff($company, UserRole::CompanyAdmin));

        $this->postJson(route('api.v1.admin.users.store'), [
            'name' => 'Agent Owendo',
            'email' => 'Agent.Owendo@Demo.test',
            'password' => 'motdepasse1',
            'role' => 'agency_agent',
            'agency_id' => $agency->id,
        ])->assertCreated()
            ->assertJsonPath('data.email', 'agent.owendo@demo.test')
            ->assertJsonPath('data.role', 'agency_agent')
            ->assertJsonPath('data.role_label', "Agent d'agence")
            ->assertJsonPath('data.agency.id', $agency->id);

        $user = User::where('email', 'agent.owendo@demo.test')->firstOrFail();
        $this->assertSame($company->id, $user->company_id);
        $this->assertTrue($user->hasRole('agency_agent'));
    }

    public function test_an_agent_without_an_agency_is_rejected(): void
    {
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::CompanyAdmin));

        $this->postJson(route('api.v1.admin.users.store'), [
            'name' => 'Agent', 'email' => 'agent@demo.test', 'password' => 'motdepasse1', 'role' => 'agency_agent',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['agency_id' => 'Un agent d\'agence doit être rattaché à une agence.']);
    }

    public function test_the_platform_admin_role_cannot_be_granted(): void
    {
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::CompanyAdmin));

        $this->postJson(route('api.v1.admin.users.store'), [
            'name' => 'Pirate', 'email' => 'pirate@demo.test', 'password' => 'motdepasse1', 'role' => 'super_admin',
        ])->assertUnprocessable()->assertJsonValidationErrors('role');
    }

    public function test_weak_passwords_are_rejected(): void
    {
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::CompanyAdmin));

        $this->postJson(route('api.v1.admin.users.store'), [
            'name' => 'Superviseur', 'email' => 'sup@demo.test', 'password' => 'abcdefgh', 'role' => 'supervisor',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'Le champ mot de passe doit contenir au moins un chiffre.']);
    }

    public function test_supervisor_cannot_manage_users_and_gets_403(): void
    {
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::Supervisor));

        $this->getJson(route('api.v1.admin.users.index'))->assertForbidden();
    }

    public function test_index_lists_only_the_company_staff(): void
    {
        $company = Company::factory()->create();
        $admin = $this->staff($company, UserRole::CompanyAdmin);
        $this->staff($company, UserRole::Supervisor);
        $this->staff(Company::factory()->create(), UserRole::Supervisor);
        Sanctum::actingAs($admin);

        $this->getJson(route('api.v1.admin.users.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_another_company_user_returns_404(): void
    {
        $foreigner = $this->staff(Company::factory()->create(), UserRole::Supervisor);
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::CompanyAdmin));

        $this->getJson(route('api.v1.admin.users.show', $foreigner))->assertNotFound();
        $this->patchJson(route('api.v1.admin.users.update', $foreigner), ['is_active' => false])->assertNotFound();

        $this->assertTrue($foreigner->fresh()->is_active);
    }

    public function test_deactivating_a_user_revokes_their_tokens(): void
    {
        $company = Company::factory()->create();
        $agent = $this->staff($company, UserRole::AgencyAgent);
        $agent->createToken('guichet');
        Sanctum::actingAs($this->staff($company, UserRole::CompanyAdmin));

        $this->patchJson(route('api.v1.admin.users.update', $agent), ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertCount(0, $agent->fresh()->tokens);
    }

    public function test_promoting_an_agent_detaches_them_from_their_agency(): void
    {
        $company = Company::factory()->create();
        $agent = $this->staff($company, UserRole::AgencyAgent);
        Sanctum::actingAs($this->staff($company, UserRole::CompanyAdmin));

        $this->patchJson(route('api.v1.admin.users.update', $agent), ['role' => 'supervisor'])
            ->assertOk()
            ->assertJsonPath('data.role', 'supervisor');

        $this->assertNull($agent->fresh()->agency_id);
    }

    public function test_a_user_cannot_deactivate_themselves(): void
    {
        $company = Company::factory()->create();
        $admin = $this->staff($company, UserRole::CompanyAdmin);
        $this->staff($company, UserRole::CompanyAdmin);
        Sanctum::actingAs($admin);

        $this->patchJson(route('api.v1.admin.users.update', $admin), ['is_active' => false])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'cannot_deactivate_self');
    }

    public function test_the_last_active_company_admin_cannot_be_demoted(): void
    {
        $company = Company::factory()->create();
        $onlyAdmin = $this->staff($company, UserRole::CompanyAdmin);
        Sanctum::actingAs(User::factory()->platformAdmin()->create());

        $this->patchJson(route('api.v1.admin.users.update', $onlyAdmin), ['role' => 'supervisor'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'last_company_admin');

        $this->assertTrue($onlyAdmin->fresh()->hasRole('company_admin'));
    }
}
