<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Refund;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RefundControllerTest extends TestCase
{
    use RefreshDatabase;

    private function refundFor(Company $company): Refund
    {
        return Refund::factory()->for(Booking::factory()->create(['departure_id' => $this->departureFor($company)->id]))->create();
    }

    public function test_supervisor_marks_a_refund_as_paid_only_once(): void
    {
        $company = Company::factory()->create();
        $refund = $this->refundFor($company);
        $supervisor = $this->staff($company, UserRole::Supervisor);
        Sanctum::actingAs($supervisor);

        $this->postJson(route('api.v1.admin.refunds.pay', $refund))
            ->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.paid_by', $supervisor->name);

        $this->postJson(route('api.v1.admin.refunds.pay', $refund))
            ->assertConflict()->assertJsonPath('code', 'refund_already_paid');
    }

    public function test_index_hides_refunds_of_other_companies(): void
    {
        $company = Company::factory()->create();
        $own = $this->refundFor($company);
        $this->refundFor(Company::factory()->create());
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->getJson(route('api.v1.admin.refunds.index', ['status' => 'pending']))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $own->id);
    }

    public function test_refund_of_another_company_returns_404(): void
    {
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::Supervisor));

        $this->postJson(route('api.v1.admin.refunds.pay', $this->refundFor(Company::factory()->create())))->assertNotFound();
    }

    public function test_agent_cannot_pay_a_refund_and_gets_403(): void
    {
        $company = Company::factory()->create();
        Sanctum::actingAs($this->staff($company, UserRole::AgencyAgent));

        $this->postJson(route('api.v1.admin.refunds.pay', $this->refundFor($company)))->assertForbidden();
    }
}
