<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Departure;
use App\Models\TransportLine;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DepartureGenerationControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Lundi 4 janvier 2027, 08:00 : le créneau de 06:00 du jour est déjà passé.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-01-04 08:00:00'));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(TransportLine $line, array $overrides = []): array
    {
        return array_merge([
            'transport_line_id' => $line->id,
            'seat_count' => 30,
            'start_date' => '2027-01-04',
            'end_date' => '2027-01-17',
            'days_of_week' => [1, 3],
            'times' => ['06:00', '13:00'],
        ], $overrides);
    }

    public function test_generates_future_slots_only_and_skips_existing_ones_on_rerun(): void
    {
        $company = Company::factory()->create();
        $line = TransportLine::factory()->for($company)->create(['base_price' => 9000]);
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        // Lundis 4 et 11, mercredis 6 et 13, à 06:00 et 13:00, moins le 4 à 06:00 (passé).
        $this->postJson(route('api.v1.admin.departures.generate'), $this->payload($line))
            ->assertCreated()
            ->assertJsonPath('data.created', 7)
            ->assertJsonPath('data.skipped', 0);

        $this->assertSame(7, Departure::where('transport_line_id', $line->id)->where('price', 9000)->count());
        $this->assertDatabaseMissing('departures', ['transport_line_id' => $line->id, 'departs_at' => '2027-01-04 06:00:00']);

        $this->postJson(route('api.v1.admin.departures.generate'), $this->payload($line))
            ->assertCreated()
            ->assertJsonPath('data.created', 0)
            ->assertJsonPath('data.skipped', 7);
    }

    public function test_rejects_a_period_longer_than_92_days(): void
    {
        $company = Company::factory()->create();
        Sanctum::actingAs($this->staff($company, UserRole::Supervisor));

        $this->postJson(route('api.v1.admin.departures.generate'), $this->payload(
            TransportLine::factory()->for($company)->create(),
            ['end_date' => '2027-06-30'],
        ))->assertUnprocessable()
            ->assertJsonValidationErrors(['end_date' => 'La période ne peut pas dépasser 92 jours.']);
    }

    public function test_rejects_a_line_of_another_company(): void
    {
        Sanctum::actingAs($this->staff(Company::factory()->create(), UserRole::Supervisor));

        $this->postJson(route('api.v1.admin.departures.generate'), $this->payload(TransportLine::factory()->create()))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('transport_line_id');

        $this->assertSame(0, Departure::withoutGlobalScopes()->count());
    }
}
