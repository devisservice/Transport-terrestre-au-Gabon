<?php

namespace App\Actions\Reports;

use App\Actions\Reports\Data\OccupancyReport;
use App\Actions\Reports\Data\OccupancyRow;
use App\Actions\Reports\Data\ReportFilters;
use App\Enums\DepartureStatus;
use App\Models\Departure;
use Illuminate\Database\Eloquent\Builder;

/**
 * Calcule le taux de remplissage des départs (places vendues / places offertes).
 * Les départs annulés sont exclus ; les billets annulés ne comptent pas comme vendus.
 */
class BuildOccupancyReport
{
    public function handle(ReportFilters $filters): OccupancyReport
    {
        $departures = Departure::query()
            ->whereBetween('departs_at', [$filters->from, $filters->to])
            ->where('status', '!=', DepartureStatus::Cancelled->value)
            ->when($filters->companyId !== null, fn (Builder $query) => $query->where('company_id', $filters->companyId))
            ->when($filters->agencyId !== null, fn (Builder $query) => $query->where('departure_agency_id', $filters->agencyId))
            ->when($filters->transportLineId !== null, fn (Builder $query) => $query->where('transport_line_id', $filters->transportLineId))
            ->with(['transportLine.originCity', 'transportLine.destinationCity'])
            ->withCount('seatedTickets')
            ->orderBy('departs_at')
            ->orderBy('id')
            ->get();

        $departureRows = $departures->map(fn (Departure $departure): OccupancyRow => new OccupancyRow(
            (string) $departure->id,
            $departure->departs_at->format('d/m/Y H:i').' — '.$departure->transportLine->label(),
            1,
            $departure->seat_count,
            min((int) $departure->seated_tickets_count, $departure->seat_count),
        ));

        $byLine = $departures
            ->groupBy('transport_line_id')
            ->map(function ($lineDepartures, int|string $lineId): OccupancyRow {
                /** @var Departure $first */
                $first = $lineDepartures->first();

                return new OccupancyRow(
                    (string) $lineId,
                    $first->transportLine->label(),
                    $lineDepartures->count(),
                    (int) $lineDepartures->sum('seat_count'),
                    (int) $lineDepartures->sum(fn (Departure $departure): int => min((int) $departure->seated_tickets_count, $departure->seat_count)),
                );
            })
            ->sortBy('label')
            ->values()
            ->all();

        $totals = new OccupancyRow(
            'total',
            'Total',
            $departureRows->count(),
            (int) $departureRows->sum(fn (OccupancyRow $row): int => $row->seatsOffered),
            (int) $departureRows->sum(fn (OccupancyRow $row): int => $row->seatsSold),
        );

        return new OccupancyReport($filters, $totals, $byLine, $departureRows->values()->all());
    }
}
