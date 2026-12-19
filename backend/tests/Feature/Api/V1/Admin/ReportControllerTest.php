<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\BookingChannel;
use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Agency;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Departure;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Departure $departure;

    private Agency $agency;

    /**
     * Jeu de données : le 5 janvier 2027, une vente en agence (2 billets, 20 000 FCFA, espèces)
     * et une vente en ligne (1 billet, 10 000 FCFA, Airtel Money) sur un départ de 30 places ;
     * le 6, une réservation annulée ; plus une vente d'une autre entreprise qui ne doit jamais apparaître.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-01-04 10:00:00'));
        $this->company = Company::factory()->create();
        $this->agency = Agency::factory()->for($this->company)->create(['name' => 'Agence Centre']);
        $this->departure = $this->departureFor($this->company, [
            'departs_at' => '2027-01-08 06:00:00',
            'seat_count' => 30,
            'departure_agency_id' => $this->agency->id,
        ]);

        $this->sale(BookingChannel::Agency, 2, PaymentMethod::Cash, '2027-01-05 09:00:00', $this->agency);
        $this->sale(BookingChannel::Online, 1, PaymentMethod::AirtelMoney, '2027-01-05 15:30:00');

        Booking::factory()->create([
            'departure_id' => $this->departure->id,
            'status' => BookingStatus::Cancelled,
            'cancelled_at' => '2027-01-06 11:00:00',
        ]);

        $foreignDeparture = $this->departureFor(Company::factory()->create(), ['departs_at' => '2027-01-08 06:00:00']);
        $foreignBooking = Booking::factory()->create(['departure_id' => $foreignDeparture->id, 'confirmed_at' => '2027-01-05 10:00:00']);
        Ticket::factory()->for($foreignBooking)->create();
        Payment::factory()->for($foreignBooking)->create(['amount' => 99000, 'paid_at' => '2027-01-05 10:00:00']);
    }

    private function sale(BookingChannel $channel, int $tickets, PaymentMethod $method, string $at, ?Agency $agency = null): void
    {
        $booking = Booking::factory()->create([
            'departure_id' => $this->departure->id,
            'agency_id' => $agency?->id,
            'channel' => $channel,
            'total_amount' => $tickets * 10000,
            'confirmed_at' => $at,
        ]);

        for ($i = 0; $i < $tickets; $i++) {
            Ticket::factory()->for($booking)->create(['price' => 10000, 'status' => TicketStatus::Valid]);
        }

        Payment::factory()->for($booking)->create([
            'method' => $method,
            'amount' => $tickets * 10000,
            'paid_at' => $at,
            'received_by_user_id' => $agency !== null ? User::factory()->create(['name' => 'Agent Centre'])->id : null,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function period(): array
    {
        return ['from' => '2027-01-01', 'to' => '2027-01-31'];
    }

    public function test_sales_report_totals_and_breakdowns_cover_only_the_user_company(): void
    {
        Sanctum::actingAs($this->staff($this->company, UserRole::Supervisor));

        $response = $this->getJson(route('api.v1.admin.reports.sales', $this->period()));

        $response->assertOk()
            ->assertJsonPath('data.totals.revenue', 30000)
            ->assertJsonPath('data.totals.payments_count', 2)
            ->assertJsonPath('data.totals.tickets_sold', 3)
            ->assertJsonPath('data.totals.average_ticket_price', 10000)
            ->assertJsonPath('data.totals.bookings_cancelled', 1)
            ->assertJsonPath('data.by_day.0.label', '05/01/2027')
            ->assertJsonPath('data.by_day.0.amount', 30000)
            ->assertJsonPath('data.by_line.0.amount', 30000);

        $this->assertEqualsCanonicalizing(
            [['Agence Centre', 20000], ['Vente en ligne', 10000]],
            collect($response->json('data.by_agency'))->map(fn (array $row): array => [$row['label'], $row['amount']])->all(),
        );
        $this->assertEqualsCanonicalizing(
            [['Espèces', 20000], ['Airtel Money', 10000]],
            collect($response->json('data.by_payment_method'))->map(fn (array $row): array => [$row['label'], $row['amount']])->all(),
        );
        $this->assertEqualsCanonicalizing(
            [['En agence', 2], ['En ligne', 1]],
            collect($response->json('data.by_channel'))->map(fn (array $row): array => [$row['label'], $row['count']])->all(),
        );
    }

    public function test_sales_report_splits_by_agent_and_deducts_refunds_paid(): void
    {
        $cancelled = Booking::withoutGlobalScopes()->where('status', BookingStatus::Cancelled)->firstOrFail();
        Refund::factory()->for($cancelled)->create(['amount' => 9000, 'status' => 'paid', 'paid_at' => '2027-01-07 10:00:00']);
        Sanctum::actingAs($this->staff($this->company, UserRole::Supervisor));

        $response = $this->getJson(route('api.v1.admin.reports.sales', $this->period()))
            ->assertOk()
            ->assertJsonPath('data.totals.refunds_paid', 9000)
            ->assertJsonPath('data.totals.net_revenue', 21000);

        $this->assertEqualsCanonicalizing(
            [['Agent Centre', 20000], ['Vente en ligne', 10000]],
            collect($response->json('data.by_agent'))->map(fn (array $row): array => [$row['label'], $row['amount']])->all(),
        );
    }

    public function test_agency_filter_keeps_only_that_agency_sales(): void
    {
        Sanctum::actingAs($this->staff($this->company, UserRole::Supervisor));

        $this->getJson(route('api.v1.admin.reports.sales', [...$this->period(), 'agency_id' => $this->agency->id]))
            ->assertOk()
            ->assertJsonPath('data.totals.revenue', 20000)
            ->assertJsonPath('data.totals.tickets_sold', 2);
    }

    public function test_platform_admin_sees_every_company_unless_filtered(): void
    {
        Sanctum::actingAs(User::factory()->platformAdmin()->create());

        $this->getJson(route('api.v1.admin.reports.sales', $this->period()))
            ->assertOk()->assertJsonPath('data.totals.revenue', 129000);

        $this->getJson(route('api.v1.admin.reports.sales', [...$this->period(), 'company_id' => $this->company->id]))
            ->assertOk()->assertJsonPath('data.totals.revenue', 30000);
    }

    public function test_staff_cannot_target_another_company_with_422(): void
    {
        Sanctum::actingAs($this->staff($this->company, UserRole::CompanyAdmin));

        $this->getJson(route('api.v1.admin.reports.sales', [...$this->period(), 'company_id' => 999]))
            ->assertUnprocessable()->assertJsonValidationErrors('company_id');
    }

    public function test_agent_cannot_read_reports_and_gets_403(): void
    {
        Sanctum::actingAs($this->staff($this->company, UserRole::AgencyAgent));

        $this->getJson(route('api.v1.admin.reports.sales', $this->period()))->assertForbidden();
    }

    public function test_rejects_a_period_longer_than_a_year(): void
    {
        Sanctum::actingAs($this->staff($this->company, UserRole::Supervisor));

        $this->getJson(route('api.v1.admin.reports.sales', ['from' => '2026-01-01', 'to' => '2027-06-30']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['to' => 'La période d\'un rapport ne peut pas dépasser 366 jours.']);
    }

    public function test_payment_journal_lists_newest_first_with_sale_context(): void
    {
        Sanctum::actingAs($this->staff($this->company, UserRole::Supervisor));

        $this->getJson(route('api.v1.admin.reports.payments', $this->period()))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.method', PaymentMethod::AirtelMoney->value)
            ->assertJsonPath('data.0.agency', null)
            ->assertJsonPath('data.1.agency', 'Agence Centre')
            ->assertJsonPath('data.1.channel_label', 'En agence');
    }

    public function test_occupancy_report_counts_sold_seats_against_offered_seats(): void
    {
        $this->departureFor($this->company, ['departs_at' => '2027-01-09 06:00:00', 'seat_count' => 30])
            ->update(['status' => 'cancelled']);
        Sanctum::actingAs($this->staff($this->company, UserRole::Supervisor));

        $this->getJson(route('api.v1.admin.reports.occupancy', $this->period()))
            ->assertOk()
            ->assertJsonPath('data.totals.departures', 1)
            ->assertJsonPath('data.totals.seats_offered', 30)
            ->assertJsonPath('data.totals.seats_sold', 3)
            ->assertJsonPath('data.totals.occupancy_rate', 10)
            ->assertJsonPath('data.by_line.0.departures', 1);
    }

    public function test_sales_export_downloads_a_pdf(): void
    {
        Sanctum::actingAs($this->staff($this->company, UserRole::Supervisor));

        $response = $this->get(route('api.v1.admin.reports.sales.export', [...$this->period(), 'format' => 'pdf']));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('rapport-ventes-2027-01-01_2027-01-31.pdf');
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_sales_export_downloads_an_excel_workbook(): void
    {
        Sanctum::actingAs($this->staff($this->company, UserRole::Supervisor));

        $response = $this->get(route('api.v1.admin.reports.sales.export', [...$this->period(), 'format' => 'xlsx']));

        $response->assertOk()->assertDownload('rapport-ventes-2027-01-01_2027-01-31.xlsx');

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($response->getFile()->getPathname()));
        $workbook = (string) $zip->getFromName('xl/workbook.xml');
        $zip->close();

        foreach (['Synthèse', 'Par jour', 'Par agence', 'Par ligne', 'Journal des paiements'] as $sheet) {
            $this->assertStringContainsString($sheet, $workbook);
        }
    }

    public function test_occupancy_export_downloads_a_pdf_and_an_excel_file(): void
    {
        Sanctum::actingAs($this->staff($this->company, UserRole::Supervisor));

        $this->get(route('api.v1.admin.reports.occupancy.export', [...$this->period(), 'format' => 'pdf']))
            ->assertOk()->assertDownload('rapport-remplissage-2027-01-01_2027-01-31.pdf');

        $this->get(route('api.v1.admin.reports.occupancy.export', [...$this->period(), 'format' => 'xlsx']))
            ->assertOk()->assertDownload('rapport-remplissage-2027-01-01_2027-01-31.xlsx');
    }

    public function test_rejects_an_unknown_export_format(): void
    {
        Sanctum::actingAs($this->staff($this->company, UserRole::Supervisor));

        $this->getJson(route('api.v1.admin.reports.sales.export', [...$this->period(), 'format' => 'csv']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['format' => 'Format d\'export invalide : pdf ou xlsx.']);
    }
}
