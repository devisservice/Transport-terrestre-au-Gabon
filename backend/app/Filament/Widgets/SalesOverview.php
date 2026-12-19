<?php

namespace App\Filament\Widgets;

use App\Actions\Reports\BuildOccupancyReport;
use App\Actions\Reports\BuildSalesReport;
use App\Enums\RefundStatus;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Refunds\RefundResource;
use App\Filament\Support\DashboardFilters;
use App\Filament\Support\Money;
use App\Models\Refund;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Chiffres clés de la période choisie.
 */
class SalesOverview extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return Dashboard::canViewReports();
    }

    protected function getStats(): array
    {
        $filters = DashboardFilters::toReport($this->pageFilters);
        $sales = app(BuildSalesReport::class)->handle($filters);
        $occupancy = app(BuildOccupancyReport::class)->handle($filters)->totals;
        $pendingRefunds = Refund::query()
            ->where('status', RefundStatus::Pending)
            ->when($filters->companyId !== null, fn ($query) => $query->where('company_id', $filters->companyId));

        return [
            Stat::make('Chiffre d\'affaires net', Money::format($sales->netRevenue()))
                ->description('Encaissé : '.Money::format($sales->revenue))
                ->icon(Heroicon::OutlinedBanknotes)->color('success'),
            Stat::make('Billets vendus', (string) $sales->ticketsSold)
                ->description($sales->bookingsCancelled.' réservation(s) annulée(s)')
                ->icon(Heroicon::OutlinedTicket)->color('primary'),
            Stat::make('Remplissage', $occupancy->rate().' %')
                ->description($occupancy->seatsSold.' / '.$occupancy->seatsOffered.' places')
                ->icon(Heroicon::OutlinedUsers)->color('primary'),
            Stat::make('Remboursements à rendre', Money::format((int) $pendingRefunds->sum('amount')))
                ->description($pendingRefunds->count().' en attente, toutes dates')
                ->url(RefundResource::getUrl())
                ->icon(Heroicon::OutlinedReceiptRefund)->color('warning'),
        ];
    }
}
