<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Support\CurrentUser;
use App\Filament\Support\Money;
use App\Models\Booking;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Historique des réservations d'un client chez ce transporteur.
 */
class BookingsRelationManager extends RelationManager
{
    protected static string $relationship = 'bookings';

    protected static ?string $title = 'Réservations';

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel('réservation')
            ->pluralModelLabel('réservations')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->visibleTo(CurrentUser::get())
                ->with(['departure.transportLine.originCity', 'departure.transportLine.destinationCity']))
            ->defaultSort('id', 'desc')
            ->recordUrl(fn (Booking $record): string => BookingResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('reference')->label('Référence'),
                TextColumn::make('line')->label('Ligne')->state(fn (Booking $record): string => $record->departure->transportLine->label()),
                TextColumn::make('departure.departs_at')->label('Départ')->dateTime('d/m/Y H:i'),
                TextColumn::make('total_amount')->label('Montant')->formatStateUsing(fn (int $state): string => Money::format($state)),
                TextColumn::make('status')->label('État')->badge(),
            ]);
    }
}
