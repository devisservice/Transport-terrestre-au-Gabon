<?php

namespace Tests\Feature\Actions\Booking;

use App\Enums\BookingStatus;
use App\Enums\TicketStatus;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpirePendingBookingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_expires_overdue_holds_and_keeps_the_others(): void
    {
        $departure = $this->departureFor(Company::factory()->create());
        $overdue = Booking::factory()->pendingPayment()->create(['departure_id' => $departure->id, 'expires_at' => now()->subMinute()]);
        $overdueTicket = Ticket::factory()->for($overdue)->create(['status' => TicketStatus::Reserved]);
        $stillHeld = Booking::factory()->pendingPayment()->create(['departure_id' => $departure->id, 'expires_at' => now()->addMinutes(5)]);
        $confirmed = Booking::factory()->create(['departure_id' => $departure->id]);

        $this->artisan('bookings:expire')
            ->expectsOutput('1 réservation(s) expirée(s).')
            ->assertSuccessful();

        $this->assertSame(BookingStatus::Expired, $overdue->fresh()->status);
        $this->assertSame(TicketStatus::Cancelled, $overdueTicket->fresh()->status);
        $this->assertSame(BookingStatus::PendingPayment, $stillHeld->fresh()->status);
        $this->assertSame(BookingStatus::Confirmed, $confirmed->fresh()->status);
    }
}
