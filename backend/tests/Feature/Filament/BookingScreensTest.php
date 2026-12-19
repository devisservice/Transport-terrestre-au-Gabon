<?php

namespace Tests\Feature\Filament;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\SellTickets;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Refunds\Pages\ListRefunds;
use App\Models\Agency;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Departure;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Ticket;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BookingScreensTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Departure $departure;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create();
        $this->departure = $this->departureFor($this->company, ['departs_at' => now()->addDays(3)]);
        $this->agent = $this->staff($this->company, UserRole::AgencyAgent);
    }

    /**
     * @param  list<array<string, mixed>>  $passengers
     * @return array<string, mixed>
     */
    private function sale(array $passengers): array
    {
        return [
            'travel_date' => $this->departure->departs_at->toDateString(),
            'departure_id' => $this->departure->id,
            'customer' => ['phone' => '+241 07 00 00 00', 'first_name' => 'Aïcha', 'last_name' => 'Mba', 'email' => null],
            'passengers' => $passengers,
        ];
    }

    public function test_agent_sells_tickets_for_a_family(): void
    {
        $undo = Repeater::fake();
        $this->actingAs($this->agent);

        Livewire::test(SellTickets::class)
            ->fillForm($this->sale([
                ['type' => 'adult', 'first_name' => 'Aïcha', 'last_name' => 'Mba', 'id_type' => 'national_id', 'id_number' => 'CNI1', 'seat_number' => 5],
                ['type' => 'child', 'first_name' => 'Léo', 'last_name' => 'Mba'],
                ['type' => 'infant', 'first_name' => 'Zoé', 'last_name' => 'Mba'],
            ]))
            ->assertSee('15 000 FCFA')
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $undo();

        $booking = Booking::query()->with('customer')->sole();
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertSame(15000, $booking->total_amount);
        $this->assertSame($this->agent->agency_id, $booking->agency_id);
        $this->assertSame('+24107000000', $booking->customer->phone);
        $this->assertSame([5, 1, null], $booking->tickets()->orderBy('id')->pluck('seat_number')->all());
        $this->assertDatabaseHas('payments', ['booking_id' => $booking->id, 'amount' => 15000, 'received_by_user_id' => $this->agent->id]);
    }

    public function test_adult_needs_an_identity_document(): void
    {
        $undo = Repeater::fake();
        $this->actingAs($this->agent);

        Livewire::test(SellTickets::class)
            ->fillForm($this->sale([['type' => 'adult', 'first_name' => 'Aïcha', 'last_name' => 'Mba']]))
            ->call('create')
            ->assertHasFormErrors(['passengers.0.id_type' => 'required', 'passengers.0.id_number' => 'required']);

        $undo();
        $this->assertDatabaseEmpty('bookings');
    }

    public function test_refused_business_rule_becomes_a_notification(): void
    {
        $undo = Repeater::fake();
        $this->actingAs($this->agent);

        Livewire::test(SellTickets::class)
            ->fillForm($this->sale([['type' => 'infant', 'first_name' => 'Zoé', 'last_name' => 'Mba']]))
            ->call('create')
            ->assertNotified('Action impossible');

        $undo();
        $this->assertDatabaseEmpty('bookings');
    }

    public function test_agent_sees_bookings_of_the_agency_and_online_ones_only(): void
    {
        $other = Agency::factory()->for($this->company)->create();
        $own = Booking::factory()->create(['departure_id' => $this->departure->id, 'agency_id' => $this->agent->agency_id]);
        $online = Booking::factory()->create(['departure_id' => $this->departure->id, 'agency_id' => null]);
        $elsewhere = Booking::factory()->create(['departure_id' => $this->departure->id, 'agency_id' => $other->id]);
        $foreign = Booking::factory()->create(['departure_id' => $this->departureFor(Company::factory()->create())->id, 'agency_id' => null]);

        $this->actingAs($this->agent);
        Livewire::test(ListBookings::class)->assertCanSeeTableRecords([$own, $online])->assertCanNotSeeTableRecords([$elsewhere, $foreign]);

        $this->actingAs($this->staff($this->company, UserRole::Supervisor));
        Livewire::test(ListBookings::class)->assertCanSeeTableRecords([$own, $online, $elsewhere])->assertCanNotSeeTableRecords([$foreign]);
    }

    public function test_agent_cashes_an_online_booking_but_cannot_cancel_it(): void
    {
        $booking = Booking::factory()->pendingPayment()->create(['departure_id' => $this->departure->id, 'agency_id' => null, 'total_amount' => 10000]);
        $this->actingAs($this->agent);

        Livewire::test(ViewBooking::class, ['record' => $booking->id])
            ->assertActionHidden('cancelBooking')
            ->callAction('pay')
            ->assertNotified('Paiement enregistré');

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function test_supervisor_cancels_then_marks_the_refund_as_paid(): void
    {
        $booking = Booking::factory()->create(['departure_id' => $this->departure->id]);
        Ticket::factory()->for($booking)->create();
        Payment::factory()->for($booking)->create(['amount' => 10000]);
        $this->actingAs($this->staff($this->company, UserRole::Supervisor));

        Livewire::test(ViewBooking::class, ['record' => $booking->id])->callAction('cancelBooking')->assertNotified('Réservation annulée');

        $refund = Refund::query()->sole();
        $this->assertSame(9000, $refund->amount);

        Livewire::test(ListRefunds::class)->assertCanSeeTableRecords([$refund])->callTableAction('pay', $refund);
        $this->assertSame('paid', $refund->fresh()->status->value);
    }

    public function test_late_cancellation_is_explained_and_changes_nothing(): void
    {
        $booking = Booking::factory()->create(['departure_id' => $this->departureFor($this->company, ['departs_at' => now()->addHours(5)])->id]);
        $this->actingAs($this->staff($this->company, UserRole::Supervisor));

        Livewire::test(ViewBooking::class, ['record' => $booking->id])->callAction('cancelBooking')->assertNotified('Action impossible');

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function test_tickets_download_from_the_booking(): void
    {
        $booking = Booking::factory()->create(['departure_id' => $this->departure->id, 'agency_id' => null]);
        Ticket::factory()->for($booking)->create();
        $this->actingAs($this->agent);

        Livewire::test(ViewBooking::class, ['record' => $booking->id])->callAction('tickets')->assertFileDownloaded("billet-{$booking->reference}.pdf");
    }

    public function test_customers_of_other_companies_are_hidden(): void
    {
        $own = Booking::factory()->create(['departure_id' => $this->departure->id])->customer;
        $foreign = Booking::factory()->create(['departure_id' => $this->departureFor(Company::factory()->create())->id])->customer;
        $this->actingAs($this->staff($this->company, UserRole::Supervisor));

        Livewire::test(ListCustomers::class)->assertCanSeeTableRecords([$own])->assertCanNotSeeTableRecords([$foreign]);
        Livewire::test(ViewCustomer::class, ['record' => $own->id])
            ->callAction('edit', ['first_name' => 'Corrigé', 'last_name' => 'Mba', 'email' => null])
            ->assertHasNoActionErrors();

        $this->assertSame('Corrigé', $own->fresh()->first_name);
        $this->get(route('filament.admin.resources.customers.view', $foreign))->assertNotFound();
    }
}
