<?php

namespace App\Filament\Widgets;

use App\Actions\Reports\Data\SalesReport;

class SalesByLineChart extends SalesBreakdownChart
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Ventes par ligne (FCFA)';

    protected string $color = 'success';

    protected function rows(SalesReport $report): array
    {
        return $report->byLine;
    }
}
