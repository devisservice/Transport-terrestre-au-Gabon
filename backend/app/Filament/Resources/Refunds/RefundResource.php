<?php

namespace App\Filament\Resources\Refunds;

use App\Actions\Booking\PayRefund;
use App\Enums\RefundStatus;
use App\Filament\Resources\Refunds\Pages\ListRefunds;
use App\Filament\Support\BusinessAction;
use App\Filament\Support\CompanyField;
use App\Filament\Support\CurrentUser;
use App\Filament\Support\Money;
use App\Models\Refund;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Remboursements dus aux voyageurs. Créés uniquement par une annulation.
 */
class RefundResource extends Resource
{
    protected static ?string $model = Refund::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptRefund;

    protected static string|UnitEnum|null $navigationGroup = 'Exploitation';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'remboursement';

    protected static ?string $pluralModelLabel = 'remboursements';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['booking.customer', 'paidBy', 'company']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('booking.reference')->label('Réservation')->searchable(),
                TextColumn::make('customer')->label('Client')
                    ->state(fn (Refund $record): string => $record->booking->customer->first_name.' '.$record->booking->customer->last_name),
                TextColumn::make('booking.customer.phone')->label('Téléphone'),
                CompanyField::column(),
                TextColumn::make('reason')->label('Motif'),
                TextColumn::make('amount')->label('À rendre')->formatStateUsing(fn (int $state): string => Money::format($state))->sortable(),
                TextColumn::make('fee_amount')->label('Frais retenus')->formatStateUsing(fn (int $state): string => Money::format($state)),
                TextColumn::make('status')->label('État')->badge(),
                TextColumn::make('paid_at')->label('Rendu le')->dateTime('d/m/Y H:i')->placeholder('—')
                    ->description(fn (Refund $record): ?string => $record->paidBy?->name),
            ])
            ->filters([
                SelectFilter::make('status')->label('État')->options(RefundStatus::class)->default(RefundStatus::Pending->value),
            ])
            ->recordActions([
                Action::make('pay')
                    ->label('Argent rendu')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription(fn (Refund $record): string => 'Confirmez avoir rendu '.Money::format($record->amount).' au voyageur. L\'application n\'envoie pas l\'argent.')
                    ->authorize('update')
                    ->visible(fn (Refund $record): bool => $record->status === RefundStatus::Pending)
                    ->action(function (Refund $record): void {
                        BusinessAction::run(fn (): Refund => app(PayRefund::class)->handle($record, CurrentUser::get()));

                        Notification::make()->success()->title('Remboursement enregistré')->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListRefunds::route('/')];
    }
}
