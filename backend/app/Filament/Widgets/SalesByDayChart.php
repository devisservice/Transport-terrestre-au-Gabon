<?php

namespace App\Filament\Widgets;

use App\Actions\Reports\Data\SalesReport;

class SalesByDayChart extends SalesBreakdownChart
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Ventes par jour (FCFA)';

    protected string $color = 'primary';

    protected int|string|array $columnSpan = 'full';

    protected function rows(SalesReport $report): array
    {
        return $report->byDay;
    }
}
