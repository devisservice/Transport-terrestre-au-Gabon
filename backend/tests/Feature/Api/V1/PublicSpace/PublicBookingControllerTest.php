<?php

namespace Tests\Feature\Api\V1\PublicSpace;

use App\Enums\BookingStatus;
use App\Enums\TicketStatus;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Departure;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicBookingControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  list<array<string, mixed>>  $passengers
     * @return array<string, mixed>
     */
    private function payload(Departure $departure, array $passengers): array
    {
        return [
            'departure_id' => $departure->id,
            'customer' => ['phone' => '+241 07 12 34 56', 'first_name' => 'Aïcha', 'last_name' => 'Mba'],
            'passengers' => array_map(fn (array $passenger): array => [
                'id_type' => 'national_id',
                'id_number' => 'CNI-001',
                ...$passenger,
            ], $passengers),
        ];
    }

    public function test_online_booking_holds_requested_and_auto_assigned_seats_until_payment(): void
    {
        $this->freezeTime();
        $departure = $this->departureFor(Company::factory()->create());

        $response = $this->postJson(route('api.v1.public.bookings.store'), $this->payload($departure, [
            ['first_name' => 'Aïcha', 'last_name' => 'Mba', 'seat_number' => 5],
            ['first_name' => 'Paul', 'last_name' => 'Mba'],
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.status', BookingStatus::PendingPayment->value)
            ->assertJsonPath('data.total_amount', 20000)
            ->assertJsonPath('data.expires_at', now()->addMinutes(15)->toIso8601String())
            ->assertJsonPath('data.tickets.0.seat_number', 5)
            ->assertJsonPath('data.tickets.1.seat_number', 1);

        $this->assertDatabaseHas('customers', ['phone' => '+24107123456', 'first_name' => 'Aïcha']);
        $this->assertSame(2, Ticket::where('departure_id', $departure->id)->where('status', TicketStatus::Reserved)->count());
    }

    public function test_returns_409_when_a_requested_seat_is_already_taken(): void
    {
        $departure = $this->departureFor(Company::factory()->create());
        Ticket::factory()->create([
            'booking_id' => Booking::factory()->create(['departure_id' => $departure->id])->id,
            'seat_number' => 5,
        ]);

        $this->postJson(route('api.v1.public.bookings.store'), $this->payload($departure, [
            ['first_name' => 'Aïcha', 'last_name' => 'Mba', 'seat_number' => 5],
        ]))->assertConflict()
            ->assertJsonPath('code', 'seats_unavailable')
            ->assertJsonPath('message', 'Siège(s) déjà réservé(s) : 5.');

        $this->assertSame(1, Booking::count());
    }

    public function test_returns_409_when_the_departure_has_fewer_free_seats_than_passengers(): void
    {
        $departure = $this->departureFor(Company::factory()->create(), ['seat_count' => 1]);

        $this->postJson(route('api.v1.public.bookings.store'), $this->payload($departure, [
            ['first_name' => 'Aïcha', 'last_name' => 'Mba'],
            ['first_name' => 'Paul', 'last_name' => 'Mba'],
        ]))->assertConflict()->assertJsonPath('code', 'not_enough_seats');
    }

    public function test_returns_422_when_sales_are_closed_for_the_departure(): void
    {
        $departure = $this->departureFor(Company::factory()->create(), ['departs_at' => now()->addMinutes(59)]);

        $this->postJson(route('api.v1.public.bookings.store'), $this->payload($departure, [
            ['first_name' => 'Aïcha', 'last_name' => 'Mba'],
        ]))->assertUnprocessable()->assertJsonPath('code', 'departure_closed');
    }

    public function test_rejects_an_empty_payload_with_422(): void
    {
        $this->postJson(route('api.v1.public.bookings.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['departure_id', 'customer.phone', 'customer.first_name', 'customer.last_name', 'passengers']);
    }

    public function test_booking_is_visible_with_its_reference_and_the_customer_phone(): void
    {
        $customer = Customer::factory()->create(['phone' => '+24107000000']);
        $booking = Booking::factory()->for($customer)->create();

        $this->getJson(route('api.v1.public.bookings.show', ['reference' => mb_strtolower($booking->reference), 'phone' => '+241 07 00 00 00']))
            ->assertOk()
            ->assertJsonPath('data.reference', $booking->reference);
    }

    public function test_booking_lookup_with_another_phone_returns_404(): void
    {
        $booking = Booking::factory()->for(Customer::factory()->create(['phone' => '+24107000000']))->create();

        $this->getJson(route('api.v1.public.bookings.show', ['reference' => $booking->reference, 'phone' => '+24106999999']))
            ->assertNotFound()
            ->assertJsonPath('code', 'not_found');
    }

    public function test_child_pays_half_and_infant_travels_free_without_a_seat(): void
    {
        $departure = $this->departureFor(Company::factory()->create(), ['seat_count' => 2]);

        $this->postJson(route('api.v1.public.bookings.store'), $this->payload($departure, [
            ['first_name' => 'Aïcha', 'last_name' => 'Mba'],
            ['first_name' => 'Léo', 'last_name' => 'Mba', 'type' => 'child', 'id_type' => null, 'id_number' => null],
            ['first_name' => 'Zoé', 'last_name' => 'Mba', 'type' => 'infant', 'id_type' => null, 'id_number' => null],
        ]))->assertCreated()
            ->assertJsonPath('data.total_amount', 15000)
            ->assertJsonPath('data.tickets.1.price', 5000)
            ->assertJsonPath('data.tickets.2.price', 0)
            ->assertJsonPath('data.tickets.2.seat_number', null);

        $this->getJson(route('api.v1.public.departures.seats', $departure))
            ->assertJsonPath('data.taken_seats', [1, 2])
            ->assertJsonPath('data.available_seats', []);
    }

    public function test_adult_without_identity_document_is_rejected_with_422(): void
    {
        $departure = $this->departureFor(Company::factory()->create());

        $this->postJson(route('api.v1.public.bookings.store'), $this->payload($departure, [
            ['first_name' => 'Aïcha', 'last_name' => 'Mba', 'id_type' => null, 'id_number' => null],
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'passengers.0.id_type' => 'La pièce d\'identité (CNI ou passeport) est obligatoire pour chaque adulte.',
            'passengers.0.id_number' => 'Le numéro de la pièce d\'identité est obligatoire pour chaque adulte.',
        ]);
    }

    public function test_infant_without_an_adult_is_rejected_with_422(): void
    {
        $departure = $this->departureFor(Company::factory()->create());

        $this->postJson(route('api.v1.public.bookings.store'), $this->payload($departure, [
            ['first_name' => 'Zoé', 'last_name' => 'Mba', 'type' => 'infant'],
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'passengers' => 'Chaque bébé doit être accompagné d\'un adulte dans la même réservation.',
        ]);
    }

    public function test_inactive_company_sells_no_ticket(): void
    {
        $departure = $this->departureFor(Company::factory()->create(['is_active' => false]));

        $this->postJson(route('api.v1.public.bookings.store'), $this->payload($departure, [
            ['first_name' => 'Aïcha', 'last_name' => 'Mba'],
        ]))->assertUnprocessable()->assertJsonPath('code', 'departure_closed');
    }

    public function test_paid_booking_downloads_its_tickets_as_pdf(): void
    {
        $booking = Booking::factory()->for(Customer::factory()->create(['phone' => '+24107000000']))->create();
        Ticket::factory()->for($booking)->create();
        Ticket::factory()->for($booking)->create(['seat_number' => null, 'passenger_type' => 'infant', 'price' => 0]);

        $response = $this->get(route('api.v1.public.bookings.tickets', ['reference' => $booking->reference, 'phone' => '+24107000000']));

        $response->assertOk()->assertDownload("billet-{$booking->reference}.pdf");
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_unpaid_booking_has_no_ticket_and_returns_409(): void
    {
        $booking = Booking::factory()->pendingPayment()->for(Customer::factory()->create(['phone' => '+24107000000']))->create();

        $this->getJson(route('api.v1.public.bookings.tickets', ['reference' => $booking->reference, 'phone' => '+24107000000']))
            ->assertConflict()->assertJsonPath('code', 'tickets_not_issued');
    }

    public function test_tickets_with_another_phone_return_404(): void
    {
        $booking = Booking::factory()->create();

        $this->getJson(route('api.v1.public.bookings.tickets', ['reference' => $booking->reference, 'phone' => '+24199999999']))
            ->assertNotFound();
    }
}
