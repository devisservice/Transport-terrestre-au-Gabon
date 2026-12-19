<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\BookingStatus;
use App\Enums\DepartureStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\TransportLine;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Création, modification, avancement et annulation des départs (DepartureController).
 */
class DepartureManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_departure_with_the_line_price_and_the_vehicle_capacity(): void
    {
        $company = Company::factory()->create();
        $line = TransportLine::factory()->for($company)->create(['base_price' => 15000]);
        $vehicle = Vehicle::factory()->for($company)->create(['seat_count' => 45]);
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->postJson(route('api.v1.admin.departures.store'), [
            'transport_line_id' => $line->id,
            'vehicle_id' => $vehicle->id,
            'departs_at' => now()->addDays(2)->setTime(6, 0)->toDateTimeString(),
        ])->assertCreated()
            ->assertJsonPath('data.price', 15000)
            ->assertJsonPath('data.seat_count', 45)
            ->assertJsonPath('data.available_seats', 45)
            ->assertJsonPath('data.status', DepartureStatus::Scheduled->value);
    }

    public function test_vip_vehicle_uses_the_line_vip_price(): void
    {
        $company = Company::factory()->create();
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->postJson(route('api.v1.admin.departures.store'), [
            'transport_line_id' => TransportLine::factory()->for($company)->create(['base_price' => 15000, 'vip_price' => 25000])->id,
            'vehicle_id' => Vehicle::factory()->for($company)->create(['vehicle_class' => 'vip'])->id,
            'departs_at' => now()->addDays(2)->toDateTimeString(),
        ])->assertCreated()->assertJsonPath('data.price', 25000);
    }

    public function test_manifest_downloads_as_pdf_for_the_company_only(): void
    {
        $company = Company::factory()->create();
        $departure = $this->departureFor($company);
        Ticket::factory()->for(Booking::factory()->create(['departure_id' => $departure->id]))->create(['passenger_id_type' => 'passport', 'passenger_id_number' => 'P123']);

        Sanctum::actingAs($this->staff($company, UserRole::AgencyAgent));
        $this->get(route('api.v1.admin.departures.manifest', $departure))->assertOk()->assertHeader('content-type', 'application/pdf');

        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::AgencyAgent));
        $this->getJson(route('api.v1.admin.departures.manifest', $departure))->assertNotFound();
    }

    public function test_rejects_a_vehicle_of_another_company_with_422(): void
    {
        $company = Company::factory()->create();
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->postJson(route('api.v1.admin.departures.store'), [
            'transport_line_id' => TransportLine::factory()->for($company)->create()->id,
            'vehicle_id' => Vehicle::factory()->create()->id,
            'departs_at' => now()->addDay()->toDateTimeString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['vehicle_id' => 'La valeur choisie pour véhicule est introuvable.']);
    }

    public function test_rejects_a_vehicle_in_maintenance(): void
    {
        $company = Company::factory()->create();
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->postJson(route('api.v1.admin.departures.store'), [
            'transport_line_id' => TransportLine::factory()->for($company)->create()->id,
            'vehicle_id' => Vehicle::factory()->for($company)->create(['status' => VehicleStatus::Maintenance])->id,
            'departs_at' => now()->addDay()->toDateTimeString(),
        ])->assertUnprocessable()->assertJsonPath('code', 'vehicle_unavailable');
    }

    public function test_requires_a_vehicle_or_a_seat_count(): void
    {
        $company = Company::factory()->create();
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->postJson(route('api.v1.admin.departures.store'), [
            'transport_line_id' => TransportLine::factory()->for($company)->create()->id,
            'departs_at' => now()->addDay()->toDateTimeString(),
        ])->assertUnprocessable()->assertJsonPath('code', 'seat_count_required');
    }

    public function test_agent_cannot_create_a_departure_and_gets_403(): void
    {
        $company = Company::factory()->create();
        Sanctum::actingAs($this->staff($company, UserRole::AgencyAgent));

        $this->postJson(route('api.v1.admin.departures.store'), [
            'transport_line_id' => TransportLine::factory()->for($company)->create()->id,
            'seat_count' => 30,
            'departs_at' => now()->addDay()->toDateTimeString(),
        ])->assertForbidden();
    }

    public function test_refuses_a_smaller_vehicle_when_a_higher_seat_is_already_sold(): void
    {
        $company = Company::factory()->create();
        $departure = $this->departureFor($company, ['seat_count' => 50]);
        $booking = Booking::factory()->create(['departure_id' => $departure->id]);
        Ticket::factory()->for($booking)->create(['seat_number' => 40]);
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->patchJson(route('api.v1.admin.departures.update', $departure), [
            'vehicle_id' => Vehicle::factory()->for($company)->create(['seat_count' => 30])->id,
        ])->assertUnprocessable()
            ->assertJsonPath('message', "Ce véhicule n'a que 30 places alors que le siège 40 est déjà vendu.");

        $this->assertSame(50, $departure->fresh()->seat_count);
    }

    public function test_changes_the_vehicle_and_its_capacity(): void
    {
        $company = Company::factory()->create();
        $departure = $this->departureFor($company, ['seat_count' => 30]);
        $vehicle = Vehicle::factory()->for($company)->create(['seat_count' => 70]);
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->patchJson(route('api.v1.admin.departures.update', $departure), ['vehicle_id' => $vehicle->id])
            ->assertOk()
            ->assertJsonPath('data.seat_count', 70)
            ->assertJsonPath('data.vehicle.id', $vehicle->id);
    }

    public function test_line_of_a_departure_cannot_be_changed(): void
    {
        $company = Company::factory()->create();
        $departure = $this->departureFor($company);
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->patchJson(route('api.v1.admin.departures.update', $departure), [
            'transport_line_id' => TransportLine::factory()->for($company)->create()->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('transport_line_id');
    }

    public function test_agent_moves_a_departure_to_boarding_then_departed(): void
    {
        $company = Company::factory()->create();
        $departure = $this->departureFor($company);
        Sanctum::actingAs($this->staff($company, UserRole::AgencyAgent));

        $this->patchJson(route('api.v1.admin.departures.status', $departure), ['status' => 'boarding'])
            ->assertOk()->assertJsonPath('data.status', 'boarding');
        $this->patchJson(route('api.v1.admin.departures.status', $departure), ['status' => 'departed'])
            ->assertOk()->assertJsonPath('data.status', 'departed');
    }

    public function test_rejects_an_impossible_status_transition(): void
    {
        $company = Company::factory()->create();
        $departure = $this->departureFor($company);
        Sanctum::actingAs($this->staff($company, UserRole::AgencyAgent));

        $this->patchJson(route('api.v1.admin.departures.status', $departure), ['status' => 'arrived'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'invalid_departure_transition');
    }

    public function test_cancelling_a_departure_cancels_its_bookings_and_lists_them(): void
    {
        $company = Company::factory()->create();
        $departure = $this->departureFor($company);
        $confirmed = Booking::factory()->create(['departure_id' => $departure->id]);
        $ticket = Ticket::factory()->for($confirmed)->create();
        Payment::factory()->for($confirmed)->create(['amount' => 10000]);
        Booking::factory()->create(['departure_id' => $departure->id, 'status' => BookingStatus::Cancelled]);
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->postJson(route('api.v1.admin.departures.cancel', $departure))
            ->assertOk()
            ->assertJsonPath('data.departure.status', DepartureStatus::Cancelled->value)
            ->assertJsonPath('data.cancelled_bookings_count', 1)
            ->assertJsonPath('data.cancelled_bookings.0.reference', $confirmed->reference)
            ->assertJsonPath('data.cancelled_bookings.0.refund.amount', 10000)
            ->assertJsonPath('data.cancelled_bookings.0.refund.fee_amount', 0)
            ->assertJsonPath('data.cancelled_bookings.0.customer.phone', $confirmed->customer->phone);

        $this->assertSame(BookingStatus::Cancelled, $confirmed->fresh()->status);
        $this->assertSame(TicketStatus::Cancelled, $ticket->fresh()->status);

        $this->postJson(route('api.v1.admin.departures.cancel', $departure))
            ->assertConflict()
            ->assertJsonPath('code', 'departure_already_cancelled');
    }
}
