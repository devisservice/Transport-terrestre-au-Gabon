<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Departure;
use App\Models\Payment;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(Departure $departure): array
    {
        return [
            'departure_id' => $departure->id,
            'customer' => ['phone' => '+24107123456', 'first_name' => 'Jean', 'last_name' => 'Ndong'],
            'passengers' => [['first_name' => 'Jean', 'last_name' => 'Ndong', 'seat_number' => 12, 'id_type' => 'passport', 'id_number' => 'P123']],
        ];
    }

    public function test_agent_sale_is_confirmed_immediately_with_a_cash_payment_from_their_agency(): void
    {
        $company = Company::factory()->create();
        $agent = $this->staff($company, UserRole::AgencyAgent);
        Sanctum::actingAs($agent);

        $response = $this->postJson(route('api.v1.admin.bookings.store'), $this->payload($this->departureFor($company)));

        $response->assertCreated()
            ->assertJsonPath('data.status', BookingStatus::Confirmed->value)
            ->assertJsonPath('data.channel', 'agency')
            ->assertJsonPath('data.tickets.0.status', TicketStatus::Valid->value)
            ->assertJsonPath('data.payments.0.method', PaymentMethod::Cash->value)
            ->assertJsonPath('data.payments.0.amount', 10000);

        $this->assertDatabaseHas('bookings', [
            'reference' => $response->json('data.reference'),
            'agency_id' => $agent->agency_id,
            'created_by_user_id' => $agent->id,
            'company_id' => $company->id,
        ]);
    }

    public function test_selling_on_another_company_departure_returns_404(): void
    {
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::AgencyAgent));
        $foreignDeparture = $this->departureFor(Company::factory()->create());

        $this->postJson(route('api.v1.admin.bookings.store'), $this->payload($foreignDeparture))
            ->assertNotFound();

        $this->assertSame(0, Booking::withoutGlobalScopes()->count());
    }

    public function test_agent_cannot_cancel_a_booking_and_gets_403(): void
    {
        $company = Company::factory()->create();
        $booking = Booking::factory()->create(['departure_id' => $this->departureFor($company)->id]);
        Sanctum::actingAs($this->staff($company, UserRole::AgencyAgent));

        $this->postJson(route('api.v1.admin.bookings.cancel', $booking))
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden');
    }

    public function test_supervisor_cancellation_frees_the_seats_and_records_a_refund_minus_ten_percent(): void
    {
        $company = Company::factory()->create();
        $booking = Booking::factory()->create(['departure_id' => $this->departureFor($company, ['departs_at' => now()->addHours(25)])->id]);
        $ticket = Ticket::factory()->for($booking)->create();
        Payment::factory()->for($booking)->create(['amount' => 10000]);
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->postJson(route('api.v1.admin.bookings.cancel', $booking))
            ->assertOk()
            ->assertJsonPath('data.status', BookingStatus::Cancelled->value)
            ->assertJsonPath('data.refund.amount', 9000)
            ->assertJsonPath('data.refund.fee_amount', 1000)
            ->assertJsonPath('data.refund.status', 'pending');

        $this->assertSame(TicketStatus::Cancelled, $ticket->fresh()->status);
    }

    public function test_paid_booking_cannot_be_cancelled_less_than_24_hours_before_departure(): void
    {
        $company = Company::factory()->create();
        $booking = Booking::factory()->create(['departure_id' => $this->departureFor($company, ['departs_at' => now()->addHours(23)])->id]);
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->postJson(route('api.v1.admin.bookings.cancel', $booking))
            ->assertUnprocessable()
            ->assertJsonPath('code', 'cancellation_too_late');

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function test_unpaid_booking_can_be_cancelled_late_without_refund(): void
    {
        $company = Company::factory()->create();
        $booking = Booking::factory()->pendingPayment()->create(['departure_id' => $this->departureFor($company, ['departs_at' => now()->addHours(3)])->id]);
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->postJson(route('api.v1.admin.bookings.cancel', $booking))->assertOk()->assertJsonPath('data.refund', null);

        $this->assertDatabaseEmpty('refunds');
    }

    public function test_cash_payment_confirms_a_pending_online_booking(): void
    {
        $company = Company::factory()->create();
        $booking = Booking::factory()->pendingPayment()->create([
            'departure_id' => $this->departureFor($company)->id,
            'total_amount' => 10000,
        ]);
        $ticket = Ticket::factory()->for($booking)->create(['status' => TicketStatus::Reserved]);
        Sanctum::actingAs($this->staff($company, UserRole::AgencyAgent));

        $this->postJson(route('api.v1.admin.bookings.payments.store', $booking), ['amount' => 10000])
            ->assertOk()
            ->assertJsonPath('data.status', BookingStatus::Confirmed->value);

        $this->assertSame(TicketStatus::Valid, $ticket->fresh()->status);
        $this->assertDatabaseHas('payments', ['booking_id' => $booking->id, 'amount' => 10000, 'method' => 'cash']);
    }

    public function test_cash_payment_with_a_wrong_amount_returns_422(): void
    {
        $company = Company::factory()->create();
        $booking = Booking::factory()->pendingPayment()->create([
            'departure_id' => $this->departureFor($company)->id,
            'total_amount' => 10000,
        ]);
        Sanctum::actingAs($this->staff($company, UserRole::AgencyAgent));

        $this->postJson(route('api.v1.admin.bookings.payments.store', $booking), ['amount' => 5000])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Montant incorrect : 10000 FCFA attendus.');

        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
    }

    public function test_cash_payment_on_an_expired_hold_returns_409(): void
    {
        $company = Company::factory()->create();
        $booking = Booking::factory()->pendingPayment()->create([
            'departure_id' => $this->departureFor($company)->id,
            'expires_at' => now()->subMinute(),
        ]);
        Sanctum::actingAs($this->staff($company, UserRole::AgencyAgent));

        $this->postJson(route('api.v1.admin.bookings.payments.store', $booking), ['amount' => $booking->total_amount])
            ->assertConflict()
            ->assertJsonPath('code', 'booking_not_payable');
    }
}
