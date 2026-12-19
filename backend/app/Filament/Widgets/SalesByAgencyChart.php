<?php

namespace App\Filament\Widgets;

use App\Actions\Reports\Data\SalesReport;

class SalesByAgencyChart extends SalesBreakdownChart
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Ventes par agence (FCFA)';

    protected string $color = 'warning';

    protected function rows(SalesReport $report): array
    {
        return $report->byAgency;
    }
}
