<?php

namespace App\Actions\Departure;

use App\Enums\DepartureStatus;
use App\Models\Departure;
use App\Models\TransportLine;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * Crée en une fois les départs d'une grille horaire sur une période.
 * Les créneaux déjà existants (même ligne, même date et heure) ou déjà passés sont ignorés,
 * ce qui permet de relancer la génération sans créer de doublons.
 */
class GenerateDepartures
{
    public function __construct(private ResolveDepartureCapacity $resolveCapacity) {}

    /**
     * @param  array{transport_line_id: int, start_date: string, end_date: string, days_of_week: list<int>, times: list<string>, vehicle_id?: int|null, departure_agency_id?: int|null, price?: int, seat_count?: int|null}  $data
     * @return array{created: int, skipped: int}
     */
    public function handle(array $data): array
    {
        $line = TransportLine::withoutGlobalScopes()->findOrFail($data['transport_line_id']);
        $vehicleClass = isset($data['vehicle_id'])
            ? Vehicle::withoutGlobalScopes()->findOrFail($data['vehicle_id'])->vehicle_class
            : null;
        $seatCount = $this->resolveCapacity->handle($data['vehicle_id'] ?? null, $data['seat_count'] ?? null);
        $daysOfWeek = array_map('intval', $data['days_of_week']);

        $slots = [];

        foreach (CarbonPeriod::create($data['start_date'], $data['end_date']) as $day) {
            if (! in_array($day->dayOfWeekIso, $daysOfWeek, true)) {
                continue;
            }

            foreach ($data['times'] as $time) {
                $departsAt = CarbonImmutable::parse($day->format('Y-m-d').' '.$time);

                if ($departsAt->isFuture()) {
                    $slots[] = $departsAt;
                }
            }
        }

        /** @var list<string> $existing */
        $existing = Departure::withoutGlobalScopes()
            ->where('transport_line_id', $line->id)
            ->whereBetween('departs_at', [$data['start_date'].' 00:00:00', $data['end_date'].' 23:59:59'])
            ->pluck('departs_at')
            ->map(fn (mixed $departsAt): string => CarbonImmutable::parse($departsAt)->format('Y-m-d H:i'))
            ->all();

        $created = 0;

        DB::transaction(function () use ($slots, $existing, $line, $vehicleClass, $data, $seatCount, &$created): void {
            foreach ($slots as $departsAt) {
                if (in_array($departsAt->format('Y-m-d H:i'), $existing, true)) {
                    continue;
                }

                Departure::create([
                    'company_id' => $line->company_id,
                    'transport_line_id' => $line->id,
                    'vehicle_id' => $data['vehicle_id'] ?? null,
                    'departure_agency_id' => $data['departure_agency_id'] ?? null,
                    'departs_at' => $departsAt,
                    'price' => $data['price'] ?? $line->priceFor($vehicleClass),
                    'seat_count' => $seatCount,
                    'status' => DepartureStatus::Scheduled,
                ]);

                $created++;
            }
        });

        return ['created' => $created, 'skipped' => count($slots) - $created];
    }
}
