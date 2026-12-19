<?php

namespace Tests\Feature\Database;

use App\Enums\TicketStatus;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Ticket;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Dernier rempart contre la double réservation : l'index unique partiel en base.
 */
class TicketSeatUniquenessTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_rejects_two_active_tickets_on_the_same_seat(): void
    {
        $booking = Booking::factory()->create(['departure_id' => $this->departureFor(Company::factory()->create())->id]);
        Ticket::factory()->for($booking)->create(['seat_number' => 7]);

        $this->expectException(UniqueConstraintViolationException::class);

        Ticket::factory()->for($booking)->create(['seat_number' => 7]);
    }

    public function test_a_cancelled_ticket_releases_its_seat(): void
    {
        $booking = Booking::factory()->create(['departure_id' => $this->departureFor(Company::factory()->create())->id]);
        Ticket::factory()->for($booking)->create(['seat_number' => 7, 'status' => TicketStatus::Cancelled]);

        $resold = Ticket::factory()->for($booking)->create(['seat_number' => 7]);

        $this->assertModelExists($resold);
    }
}
