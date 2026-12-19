<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompanyControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_platform_admin_creates_a_company_with_its_legal_data_and_logo(): void
    {
        Company::factory()->create(['slug' => 'ogooue-express']);
        Sanctum::actingAs(User::factory()->platformAdmin()->create());

        $this->post(route('api.v1.admin.companies.store'), [
            'name' => 'Ogooué Express', 'tax_id' => 'NIF123', 'rccm' => 'RCCM456',
            'logo' => UploadedFile::fake()->image('logo.png', 200, 100),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.tax_id', 'NIF123')
            ->assertJsonPath('data.rccm', 'RCCM456')
            ->assertJsonPath('data.is_active', true);

        $company = Company::where('slug', 'ogooue-express-2')->firstOrFail();
        Storage::disk('public')->assertExists((string) $company->logo_path);
    }

    public function test_tax_id_rccm_and_logo_are_required(): void
    {
        Sanctum::actingAs(User::factory()->platformAdmin()->create());

        $this->postJson(route('api.v1.admin.companies.store'), ['name' => 'Ogooué Express'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tax_id' => 'Le champ NIF est obligatoire.', 'rccm', 'logo']);
    }

    public function test_replacing_the_logo_deletes_the_previous_file(): void
    {
        Storage::disk('public')->put('company-logos/ancien.png', 'x');
        $company = Company::factory()->create(['logo_path' => 'company-logos/ancien.png']);
        Sanctum::actingAs(User::factory()->platformAdmin()->create());

        $this->post(route('api.v1.admin.companies.update', $company), [
            '_method' => 'PATCH', 'logo' => UploadedFile::fake()->image('nouveau.png'),
        ], ['Accept' => 'application/json'])->assertOk();

        Storage::disk('public')->assertMissing('company-logos/ancien.png');
        Storage::disk('public')->assertExists((string) $company->fresh()->logo_path);
    }

    public function test_company_admin_cannot_manage_companies_and_gets_403(): void
    {
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::CompanyAdmin));

        $this->getJson(route('api.v1.admin.companies.index'))->assertForbidden();
    }
}
