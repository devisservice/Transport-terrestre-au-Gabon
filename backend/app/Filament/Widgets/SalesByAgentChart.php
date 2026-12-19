<?php

namespace App\Filament\Widgets;

use App\Actions\Reports\Data\SalesReport;

class SalesByAgentChart extends SalesBreakdownChart
{
    protected static ?int $sort = 5;

    protected ?string $heading = 'Ventes par agent (FCFA)';

    protected string $color = 'primary';

    protected int|string|array $columnSpan = 'full';

    protected function rows(SalesReport $report): array
    {
        return $report->byAgent;
    }
}
