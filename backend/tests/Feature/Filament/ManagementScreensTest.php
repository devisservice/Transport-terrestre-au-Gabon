<?php

namespace Tests\Feature\Filament;

use App\Enums\DepartureStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Companies\Pages\ManageCompanies;
use App\Filament\Resources\Departures\Pages\ListDepartures;
use App\Filament\Resources\Departures\Pages\ViewDeparture;
use App\Filament\Resources\Departures\RelationManagers\TicketsRelationManager;
use App\Filament\Resources\TransportLines\Pages\ManageTransportLines;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Resources\Vehicles\Pages\ManageVehicles;
use App\Filament\Widgets\SalesByDayChart;
use App\Filament\Widgets\SalesOverview;
use App\Filament\Widgets\UpcomingDepartures;
use App\Models\Agency;
use App\Models\Booking;
use App\Models\City;
use App\Models\Company;
use App\Models\Departure;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\TransportLine;
use App\Models\User;
use App\Models\Vehicle;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ManagementScreensTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create();
    }

    private function actingAsRole(UserRole $role): User
    {
        $user = $this->staff($this->company, $role);
        $this->actingAs($user);

        return $user;
    }

    public function test_supervisor_adds_a_line_to_the_own_company(): void
    {
        $this->actingAsRole(UserRole::Supervisor);
        [$origin, $destination] = City::factory()->count(2)->create();

        Livewire::test(ManageTransportLines::class)->callAction('create', [
            'origin_city_id' => $origin->id, 'destination_city_id' => $destination->id,
            'base_price' => 15000, 'vip_price' => 25000, 'estimated_duration_minutes' => 300, 'is_active' => true,
            'company_id' => Company::factory()->create()->id,
        ])->assertHasNoActionErrors();

        $line = TransportLine::query()->sole();
        $this->assertSame($this->company->id, $line->company_id);
        $this->assertSame(25000, $line->vip_price);

        Livewire::test(ManageTransportLines::class)->callAction('create', [
            'origin_city_id' => $origin->id, 'destination_city_id' => $destination->id,
            'base_price' => 15000, 'estimated_duration_minutes' => 300,
        ])->assertHasActionErrors(['destination_city_id']);
    }

    public function test_the_same_registration_is_unique_only_within_a_company(): void
    {
        Vehicle::factory()->create(['registration_number' => 'AB-1']);
        $this->actingAsRole(UserRole::Supervisor);
        $data = ['registration_number' => 'AB-1', 'seat_count' => 30, 'vehicle_class' => 'standard', 'status' => 'active'];

        Livewire::test(ManageVehicles::class)->callAction('create', $data)->assertHasNoActionErrors();
        Livewire::test(ManageVehicles::class)->callAction('create', $data)->assertHasActionErrors(['registration_number']);
    }

    public function test_supervisor_creates_a_departure_with_the_vip_price(): void
    {
        $this->actingAsRole(UserRole::Supervisor);
        $line = TransportLine::factory()->for($this->company)->create(['base_price' => 10000, 'vip_price' => 18000]);
        $vehicle = Vehicle::factory()->for($this->company)->create(['vehicle_class' => 'vip', 'seat_count' => 20]);

        Livewire::test(ListDepartures::class)->callAction('create', [
            'transport_line_id' => $line->id, 'vehicle_id' => $vehicle->id, 'departs_at' => now()->addDay()->format('Y-m-d H:i'),
        ])->assertHasNoActionErrors();

        $departure = Departure::query()->sole();
        $this->assertSame(18000, $departure->price);
        $this->assertSame(20, $departure->seat_count);
    }

    public function test_supervisor_generates_a_series_of_departures(): void
    {
        $undo = Repeater::fake();
        $this->actingAsRole(UserRole::Supervisor);
        $line = TransportLine::factory()->for($this->company)->create();

        Livewire::test(ListDepartures::class)->callAction('generate', [
            'transport_line_id' => $line->id, 'seat_count' => 30,
            'start_date' => now()->addDay()->toDateString(), 'end_date' => now()->addDays(7)->toDateString(),
            'days_of_week' => [1, 2, 3, 4, 5, 6, 7], 'times' => [['time' => '07:00'], ['time' => '13:30']],
        ])->assertHasNoActionErrors()->assertNotified('14 départ(s) créé(s)');

        $undo();
        $this->assertSame(14, Departure::query()->count());
    }

    public function test_a_line_of_another_company_cannot_be_used(): void
    {
        $this->actingAsRole(UserRole::Supervisor);

        Livewire::test(ListDepartures::class)->callAction('create', [
            'transport_line_id' => TransportLine::factory()->create()->id, 'seat_count' => 20, 'departs_at' => now()->addDay()->format('Y-m-d H:i'),
        ])->assertHasActionErrors(['transport_line_id']);

        $this->assertSame(0, Departure::query()->count());
    }

    public function test_price_can_change_while_the_vehicle_is_in_maintenance(): void
    {
        $this->actingAsRole(UserRole::Supervisor);
        $vehicle = Vehicle::factory()->for($this->company)->create(['status' => 'maintenance', 'seat_count' => 30]);
        $departure = $this->departureFor($this->company, ['vehicle_id' => $vehicle->id, 'departs_at' => now()->addDays(2)]);

        Livewire::test(ViewDeparture::class, ['record' => $departure->id])
            ->mountAction('edit')
            ->fillForm(['price' => 12000])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertSame(12000, $departure->fresh()->price);
    }

    public function test_agent_boards_a_passenger_but_cannot_edit_or_cancel_the_departure(): void
    {
        $this->actingAsRole(UserRole::AgencyAgent);
        $departure = $this->departureFor($this->company);
        $ticket = Ticket::factory()->for(Booking::factory()->create(['departure_id' => $departure->id]))->create();

        Livewire::test(ViewDeparture::class, ['record' => $departure->id])
            ->assertActionHidden('cancelDeparture')
            ->assertActionHidden('edit')
            ->callAction('to_boarding')
            ->callAction('manifest')
            ->assertFileDownloaded();

        Livewire::test(TicketsRelationManager::class, ['ownerRecord' => $departure->fresh(), 'pageClass' => ViewDeparture::class])
            ->callTableAction('board', $ticket);

        $this->assertSame(DepartureStatus::Boarding, $departure->fresh()->status);
        $this->assertSame(TicketStatus::Boarded, $ticket->fresh()->status);
    }

    public function test_supervisor_cancels_a_departure_with_a_full_refund(): void
    {
        $this->actingAsRole(UserRole::Supervisor);
        $departure = $this->departureFor($this->company);
        $booking = Booking::factory()->create(['departure_id' => $departure->id]);
        Payment::factory()->for($booking)->create(['amount' => 10000]);

        Livewire::test(ViewDeparture::class, ['record' => $departure->id])->callAction('cancelDeparture')->assertNotified('Départ annulé');

        $this->assertDatabaseHas('refunds', ['booking_id' => $booking->id, 'amount' => 10000, 'fee_amount' => 0]);
    }

    public function test_company_admin_manages_only_the_own_staff(): void
    {
        $admin = $this->actingAsRole(UserRole::CompanyAdmin);
        $foreign = $this->staff(Company::factory()->create(), UserRole::Supervisor);
        $agency = Agency::factory()->for($this->company)->create();

        Livewire::test(ManageUsers::class)
            ->assertCanSeeTableRecords([$admin])
            ->assertCanNotSeeTableRecords([$foreign])
            ->callAction('create', [
                'name' => 'Nouvel agent', 'email' => 'Agent@Example.test', 'password' => 'motdepasse1',
                'role' => 'agency_agent', 'agency_id' => $agency->id, 'is_active' => true,
            ])->assertHasNoActionErrors();

        $agent = User::query()->where('email', 'agent@example.test')->sole();
        $this->assertSame($this->company->id, $agent->company_id);
        $this->assertTrue($agent->hasRole(UserRole::AgencyAgent->value));

        Livewire::test(ManageUsers::class)
            ->callTableAction('edit', $admin, ['is_active' => false])
            ->assertNotified('Action impossible');
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_platform_role_cannot_be_assigned(): void
    {
        $this->actingAsRole(UserRole::CompanyAdmin);

        Livewire::test(ManageUsers::class)->callAction('create', [
            'name' => 'Pirate', 'email' => 'pirate@example.test', 'password' => 'motdepasse1', 'role' => 'super_admin', 'is_active' => true,
        ])->assertHasActionErrors(['role']);
    }

    public function test_company_admin_resets_the_two_factor_of_a_colleague(): void
    {
        $this->actingAsRole(UserRole::CompanyAdmin);
        $colleague = $this->staff($this->company);
        $colleague->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        Livewire::test(ManageUsers::class)->callTableAction('resetTwoFactor', $colleague);

        $this->assertFalse($colleague->fresh()->hasTwoFactor());
    }

    public function test_platform_admin_creates_a_company_with_its_logo(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->platformAdmin()->create());

        Livewire::test(ManageCompanies::class)->callAction('create', [
            'name' => 'Ogooué Express', 'tax_id' => 'NIF1', 'rccm' => 'RCCM1',
            'logo_path' => UploadedFile::fake()->image('logo.png', 200, 100), 'is_active' => true,
        ])->assertHasNoActionErrors();

        $company = Company::query()->where('slug', 'ogooue-express')->sole();
        Storage::disk('public')->assertExists((string) $company->logo_path);
    }

    public function test_dashboard_shows_figures_to_supervisors_only(): void
    {
        $booking = Booking::factory()->create(['departure_id' => $this->departureFor($this->company)->id]);
        Payment::factory()->for($booking)->create(['amount' => 12345, 'paid_at' => now()]);

        $this->actingAsRole(UserRole::Supervisor);
        Livewire::test(SalesOverview::class)->assertSee('12 345 FCFA');
        Livewire::test(SalesByDayChart::class)->assertOk();
        Livewire::test(UpcomingDepartures::class)->assertCanSeeTableRecords([Departure::query()->sole()]);
        Livewire::test(Dashboard::class)->callAction('export', ['report' => 'sales', 'format' => 'xlsx'])->assertFileDownloaded();
        Livewire::test(Dashboard::class)->callAction('export', ['report' => 'occupancy', 'format' => 'pdf'])->assertFileDownloaded();

        $this->actingAsRole(UserRole::AgencyAgent);
        $this->assertFalse(SalesOverview::canView());
        Livewire::test(Dashboard::class)->assertActionHidden('export');
    }
}
