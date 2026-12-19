<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TicketBoardingControllerTest extends TestCase
{
    use RefreshDatabase;

    private function ticketFor(Company $company, TicketStatus $status = TicketStatus::Valid): Ticket
    {
        $booking = Booking::factory()->create(['departure_id' => $this->departureFor($company)->id]);

        return Ticket::factory()->for($booking)->create(['status' => $status]);
    }

    public function test_valid_ticket_is_boarded_once(): void
    {
        $company = Company::factory()->create();
        $ticket = $this->ticketFor($company);
        $agent = $this->staff($company, UserRole::AgencyAgent);
        Sanctum::actingAs($agent);

        $this->postJson(route('api.v1.admin.tickets.board'), ['code' => $ticket->code])
            ->assertOk()
            ->assertJsonPath('data.status', TicketStatus::Boarded->value);

        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'boarded_by_user_id' => $agent->id]);

        $this->postJson(route('api.v1.admin.tickets.board'), ['code' => $ticket->code])
            ->assertConflict()
            ->assertJsonPath('code', 'ticket_already_boarded');
    }

    public function test_unpaid_ticket_is_refused_with_422(): void
    {
        $company = Company::factory()->create();
        $ticket = $this->ticketFor($company, TicketStatus::Reserved);
        Sanctum::actingAs($this->staff($company, UserRole::AgencyAgent));

        $this->postJson(route('api.v1.admin.tickets.board'), ['code' => $ticket->code])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'ticket_not_paid');
    }

    public function test_cancelled_ticket_is_refused_with_422(): void
    {
        $company = Company::factory()->create();
        $ticket = $this->ticketFor($company, TicketStatus::Cancelled);
        Sanctum::actingAs($this->staff($company, UserRole::AgencyAgent));

        $this->postJson(route('api.v1.admin.tickets.board'), ['code' => $ticket->code])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'ticket_cancelled');
    }

    public function test_ticket_of_another_company_returns_404(): void
    {
        $ticket = $this->ticketFor(Company::factory()->create());
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::AgencyAgent));

        $this->postJson(route('api.v1.admin.tickets.board'), ['code' => $ticket->code])
            ->assertNotFound();

        $this->assertSame(TicketStatus::Valid, $ticket->fresh()->status);
    }
}
