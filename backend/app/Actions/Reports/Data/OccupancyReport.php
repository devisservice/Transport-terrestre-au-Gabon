<?php

namespace App\Actions\Reports\Data;

/**
 * Rapport de remplissage des départs (hors départs annulés) d'une période.
 */
final readonly class OccupancyReport
{
    /**
     * @param  list<OccupancyRow>  $byLine
     * @param  list<OccupancyRow>  $departures  Un élément par départ (label = date + ligne)
     */
    public function __construct(
        public ReportFilters $filters,
        public OccupancyRow $totals,
        public array $byLine,
        public array $departures,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(bool $withDepartures = false): array
    {
        $data = [
            'filters' => $this->filters->toArray(),
            'totals' => $this->totals->toArray(),
            'by_line' => array_map(fn (OccupancyRow $row): array => $row->toArray(), $this->byLine),
        ];

        if ($withDepartures) {
            $data['departures'] = array_map(fn (OccupancyRow $row): array => $row->toArray(), $this->departures);
        }

        return $data;
    }
}
