<?php

namespace App\Actions\Reports\Export;

use App\Actions\Reports\Data\OccupancyReport;
use App\Actions\Reports\Data\OccupancyRow;
use App\Actions\Reports\Data\ReportHeader;
use Symfony\Component\HttpFoundation\Response;

/**
 * Export du rapport de remplissage : synthèse, par ligne, et détail par départ.
 */
class ExportOccupancyReport
{
    public function __construct(private ReportFileResponse $files) {}

    public function handle(OccupancyReport $report, ReportHeader $header, string $format): Response
    {
        $fileName = 'rapport-remplissage-'.$report->filters->fileSuffix().'.'.$format;

        if ($format === 'pdf') {
            return $this->files->pdf('reports.occupancy', ['report' => $report, 'header' => $header], $fileName);
        }

        return $this->files->xlsx(function (XlsxWorkbook $workbook) use ($report, $header): void {
            $workbook->summarySheet($header, [
                'Départs' => $report->totals->departures,
                'Places offertes' => $report->totals->seatsOffered,
                'Places vendues' => $report->totals->seatsSold,
                'Taux de remplissage (%)' => $report->totals->rate(),
            ]);

            $headers = ['Départs', 'Places offertes', 'Places vendues', 'Taux (%)'];
            $values = fn (OccupancyRow $row): array => [$row->departures, $row->seatsOffered, $row->seatsSold, $row->rate()];

            $workbook->sheet('Par ligne', ['Ligne', ...$headers], array_map(
                fn (OccupancyRow $row): array => [$row->label, ...$values($row)],
                $report->byLine,
            ));

            $workbook->sheet('Par départ', ['Départ', 'Places offertes', 'Places vendues', 'Taux (%)'], array_map(
                fn (OccupancyRow $row): array => [$row->label, $row->seatsOffered, $row->seatsSold, $row->rate()],
                $report->departures,
            ));
        }, $fileName);
    }
}
