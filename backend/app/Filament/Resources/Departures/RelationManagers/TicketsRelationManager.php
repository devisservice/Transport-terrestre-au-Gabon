<?php

namespace App\Filament\Resources\Departures\RelationManagers;

use App\Actions\Booking\BoardTicket;
use App\Enums\TicketStatus;
use App\Filament\Support\BusinessAction;
use App\Filament\Support\CurrentUser;
use App\Models\Ticket;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Passagers d'un départ, avec le pointage à l'embarquement.
 */
class TicketsRelationManager extends RelationManager
{
    protected static string $relationship = 'tickets';

    protected static ?string $title = 'Passagers';

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel('passager')
            ->pluralModelLabel('passagers')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('booking')->orderByRaw('seat_number IS NULL')->orderBy('seat_number'))
            ->columns([
                TextColumn::make('seat_number')->label('Siège')->placeholder('Sans siège'),
                TextColumn::make('passenger_last_name')->label('Nom')->searchable(),
                TextColumn::make('passenger_first_name')->label('Prénom')->searchable(),
                TextColumn::make('passenger_type')->label('Type'),
                TextColumn::make('passenger_id_number')->label('Pièce d\'identité')->placeholder('—')
                    ->formatStateUsing(fn (string $state, Ticket $record): string => trim($record->passenger_id_type?->label().' '.$state)),
                TextColumn::make('booking.reference')->label('Réservation')->searchable(),
                TextColumn::make('status')->label('Billet')->badge(),
            ])
            ->filters([
                Filter::make('active')->label('Masquer les annulés')->toggle()->default()
                    ->query(fn (Builder $query): Builder => $query->where('status', '!=', TicketStatus::Cancelled)),
            ])
            ->recordActions([
                Action::make('board')
                    ->label('Embarquer')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->authorize('update')
                    ->visible(fn (Ticket $record): bool => $record->status === TicketStatus::Valid)
                    ->action(function (Ticket $record): void {
                        BusinessAction::run(fn (): Ticket => app(BoardTicket::class)->handle($record, CurrentUser::get()));

                        Notification::make()->success()->title($record->passenger_first_name.' '.$record->passenger_last_name.' est embarqué(e)')->send();
                    }),
            ]);
    }
}
