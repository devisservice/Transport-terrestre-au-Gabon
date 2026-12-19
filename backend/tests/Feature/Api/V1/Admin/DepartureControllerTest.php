<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DepartureControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_only_the_departures_of_the_user_company(): void
    {
        $company = Company::factory()->create();
        $own = $this->departureFor($company);
        $this->departureFor(Company::factory()->create());
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->getJson(route('api.v1.admin.departures.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
    }

    public function test_platform_admin_sees_departures_of_every_company(): void
    {
        $this->departureFor(Company::factory()->create());
        $this->departureFor(Company::factory()->create());
        Sanctum::actingAs(User::factory()->platformAdmin()->create());

        $this->getJson(route('api.v1.admin.departures.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_another_company_departure_returns_404(): void
    {
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::Supervisor));

        $this->getJson(route('api.v1.admin.departures.show', $this->departureFor(Company::factory()->create())))
            ->assertNotFound();
    }

    public function test_manifest_lists_active_passengers_by_seat(): void
    {
        $company = Company::factory()->create();
        $departure = $this->departureFor($company);
        $booking = Booking::factory()->create(['departure_id' => $departure->id]);
        Ticket::factory()->for($booking)->create(['seat_number' => 9]);
        Ticket::factory()->for($booking)->create(['seat_number' => 2]);
        Sanctum::actingAs($this->staff($company, UserRole::AgencyAgent));

        $this->getJson(route('api.v1.admin.departures.show', $departure))
            ->assertOk()
            ->assertJsonPath('data.departure.available_seats', 28)
            ->assertJsonPath('data.passengers.0.seat_number', 2)
            ->assertJsonPath('data.passengers.1.seat_number', 9);
    }
}
