<?php

namespace Tests\Feature\Filament;

use App\Enums\UserRole;
use App\Filament\Resources\Agencies\AgencyResource;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Cities\CityResource;
use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Departures\DepartureResource;
use App\Filament\Resources\Refunds\RefundResource;
use App\Filament\Resources\TransportLines\TransportLineResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Vehicles\VehicleResource;
use App\Models\Company;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    private const OPERATIONS = [BookingResource::class, DepartureResource::class, CustomerResource::class];

    private const MANAGEMENT = [RefundResource::class, TransportLineResource::class, VehicleResource::class, AgencyResource::class];

    private const PLATFORM = [CompanyResource::class, CityResource::class];

    /**
     * @return array<string, array{UserRole, list<class-string>, list<class-string>}>
     */
    public static function roles(): array
    {
        return [
            'agent' => [UserRole::AgencyAgent, self::OPERATIONS, [...self::MANAGEMENT, UserResource::class, ...self::PLATFORM]],
            'superviseur' => [UserRole::Supervisor, [...self::OPERATIONS, ...self::MANAGEMENT], [UserResource::class, ...self::PLATFORM]],
            'administrateur transporteur' => [UserRole::CompanyAdmin, [...self::OPERATIONS, ...self::MANAGEMENT, UserResource::class], self::PLATFORM],
        ];
    }

    /**
     * @param  list<class-string>  $allowed
     * @param  list<class-string>  $forbidden
     */
    #[DataProvider('roles')]
    public function test_each_role_opens_only_its_screens(UserRole $role, array $allowed, array $forbidden): void
    {
        $user = $this->staff(Company::factory()->create(), $role);
        $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->actingAs($user);

        $this->get(Filament::getUrl())->assertOk();

        foreach ($allowed as $resource) {
            $this->get($resource::getUrl())->assertOk();
        }

        foreach ($forbidden as $resource) {
            $this->get($resource::getUrl())->assertForbidden();
        }
    }

    public function test_platform_admin_opens_every_screen_but_cannot_sell(): void
    {
        $this->actingAs(User::factory()->platformAdmin()->withTwoFactor()->create());

        foreach ([...self::OPERATIONS, ...self::MANAGEMENT, UserResource::class, ...self::PLATFORM] as $resource) {
            $this->get($resource::getUrl())->assertOk();
        }

        $this->get(BookingResource::getUrl('create'))->assertForbidden();
    }

    public function test_guest_is_sent_to_the_login_page(): void
    {
        $this->get('/admin')->assertRedirect(Filament::getLoginUrl());
    }

    public function test_disabled_account_is_refused(): void
    {
        $user = $this->staff(Company::factory()->create(), UserRole::Supervisor);
        $user->update(['is_active' => false]);

        $this->actingAs($user)->get(DepartureResource::getUrl())->assertForbidden();
    }

    public function test_admins_without_two_factor_are_sent_to_the_setup_page(): void
    {
        $setupUrl = Filament::getSetUpRequiredMultiFactorAuthenticationUrl();

        $this->actingAs($this->staff(Company::factory()->create()))->get(DepartureResource::getUrl())->assertRedirect($setupUrl);
        $this->actingAs(User::factory()->platformAdmin()->create())->get(CompanyResource::getUrl())->assertRedirect($setupUrl);

        $this->get($setupUrl)->assertOk();
    }

    public function test_agent_does_not_need_two_factor(): void
    {
        $this->actingAs($this->staff(Company::factory()->create(), UserRole::AgencyAgent))
            ->get(DepartureResource::getUrl())->assertOk();
    }

    public function test_records_of_another_company_return_404(): void
    {
        $foreign = $this->departureFor(Company::factory()->create());

        $this->actingAs($this->staff(Company::factory()->create(), UserRole::Supervisor))
            ->get(DepartureResource::getUrl('view', ['record' => $foreign]))->assertNotFound();
    }
}
