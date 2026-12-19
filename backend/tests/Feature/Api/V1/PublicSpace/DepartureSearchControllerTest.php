<?php

namespace Tests\Feature\Api\V1\PublicSpace;

use App\Models\Booking;
use App\Models\Company;
use App\Models\Departure;
use App\Models\Ticket;
use App\Models\TransportLine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartureSearchControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_open_departures_of_the_requested_line_and_date_with_available_seats(): void
    {
        $departure = $this->departureFor(Company::factory()->create(), ['departs_at' => now()->addDay()->setTime(8, 0)]);
        Ticket::factory()->count(2)->sequence(['seat_number' => 1], ['seat_number' => 2])->create([
            'booking_id' => Booking::factory()->create(['departure_id' => $departure->id])->id,
        ]);

        $response = $this->getJson(route('api.v1.public.departures.index', [
            'origin_city_id' => $departure->transportLine->origin_city_id,
            'destination_city_id' => $departure->transportLine->destination_city_id,
            'date' => $departure->departs_at->toDateString(),
        ]));

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $departure->id)
            ->assertJsonPath('data.0.available_seats', 28)
            ->assertJsonPath('data.0.currency', 'XAF');
    }

    public function test_excludes_cancelled_departures_and_departures_closed_for_sale(): void
    {
        $this->travelTo(now()->setTime(8, 0));
        $company = Company::factory()->create();
        $line = TransportLine::factory()->for($company)->create();
        Departure::factory()->for($line)->cancelled()->create(['departs_at' => now()->addHours(5)]);
        Departure::factory()->for($line)->closedForSale()->create();

        $this->getJson(route('api.v1.public.departures.index', [
            'origin_city_id' => $line->origin_city_id,
            'destination_city_id' => $line->destination_city_id,
            'date' => now()->toDateString(),
        ]))->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_rejects_identical_origin_and_destination_with_422(): void
    {
        $line = TransportLine::factory()->create();

        $this->getJson(route('api.v1.public.departures.index', [
            'origin_city_id' => $line->origin_city_id,
            'destination_city_id' => $line->origin_city_id,
            'date' => now()->toDateString(),
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['destination_city_id' => 'La destination doit être différente de la ville de départ.']);
    }

    public function test_seat_map_lists_taken_and_available_seats(): void
    {
        $departure = $this->departureFor(Company::factory()->create(), ['seat_count' => 4]);
        Ticket::factory()->create([
            'booking_id' => Booking::factory()->create(['departure_id' => $departure->id])->id,
            'seat_number' => 3,
        ]);

        $this->getJson(route('api.v1.public.departures.seats', $departure))
            ->assertOk()
            ->assertJsonPath('data.taken_seats', [3])
            ->assertJsonPath('data.available_seats', [1, 2, 4])
            ->assertJsonPath('data.is_open_for_sale', true);
    }
}
