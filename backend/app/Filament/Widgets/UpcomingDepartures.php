<?php

namespace App\Filament\Widgets;

use App\Enums\DepartureStatus;
use App\Filament\Resources\Departures\DepartureResource;
use App\Models\Departure;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Prochains départs, pour tout le personnel.
 */
class UpcomingDepartures extends TableWidget
{
    protected static ?int $sort = 6;

    protected static ?string $heading = 'Prochains départs';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return DepartureResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => DepartureResource::getEloquentQuery()
                ->whereIn('status', [DepartureStatus::Scheduled, DepartureStatus::Boarding])
                ->where('departs_at', '>=', now()->subHour()))
            ->defaultSort('departs_at')
            ->defaultPaginationPageOption(5)
            ->recordUrl(fn (Departure $record): string => DepartureResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('Aucun départ programmé')
            ->columns(DepartureResource::columns());
    }
}
