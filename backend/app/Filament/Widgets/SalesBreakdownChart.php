<?php

namespace App\Filament\Widgets;

use App\Actions\Reports\BuildSalesReport;
use App\Actions\Reports\Data\BreakdownRow;
use App\Actions\Reports\Data\SalesReport;
use App\Filament\Pages\Dashboard;
use App\Filament\Support\DashboardFilters;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Base des graphiques de ventes : une ventilation du rapport, en FCFA.
 */
abstract class SalesBreakdownChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '260px';

    /**
     * @return list<BreakdownRow>
     */
    abstract protected function rows(SalesReport $report): array;

    public static function canView(): bool
    {
        return Dashboard::canViewReports();
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $rows = $this->rows(app(BuildSalesReport::class)->handle(DashboardFilters::toReport($this->pageFilters)));

        return [
            'datasets' => [[
                'label' => 'Encaissé (FCFA)',
                'data' => array_map(fn (BreakdownRow $row): int => $row->amount, $rows),
                'maxBarThickness' => 48,
            ]],
            'labels' => array_map(fn (BreakdownRow $row): string => $row->label, $rows),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }
}
