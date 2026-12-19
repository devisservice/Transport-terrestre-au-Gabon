<?php

namespace App\Filament\Resources\Bookings;

use App\Enums\BookingChannel;
use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\SellTickets;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Support\CompanyField;
use App\Filament\Support\CurrentUser;
use App\Filament\Support\Money;
use App\Models\Booking;
use App\Models\Ticket;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Réservations : vente au guichet, encaissement, billets et annulation.
 */
class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Exploitation';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'réservation';

    protected static ?string $pluralModelLabel = 'réservations';

    /**
     * La vente est faite par le personnel d'un transporteur, pas par la plateforme :
     * l'argent est encaissé dans la caisse du transporteur.
     */
    public static function canCreate(): bool
    {
        return ! CurrentUser::isPlatformAdmin() && parent::canCreate();
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Réservation')->columnSpanFull()->columns(['default' => 2, 'lg' => 4])->schema([
                TextEntry::make('reference')->label('Référence')->copyable(),
                TextEntry::make('status')->label('État')->badge(),
                TextEntry::make('total_amount')->label('Montant')->formatStateUsing(fn (int $state): string => Money::format($state)),
                TextEntry::make('channel')->label('Vente'),
                TextEntry::make('line')->label('Ligne')->state(fn (Booking $record): string => $record->departure->transportLine->label()),
                TextEntry::make('departure.departs_at')->label('Départ')->dateTime('d/m/Y H:i'),
                TextEntry::make('customer')->label('Client')
                    ->state(fn (Booking $record): string => $record->customer->first_name.' '.$record->customer->last_name),
                TextEntry::make('customer.phone')->label('Téléphone'),
                TextEntry::make('createdBy.name')->label('Vendu par')->placeholder('Vente en ligne'),
                TextEntry::make('agency.name')->label('Agence')->placeholder('—'),
                TextEntry::make('created_at')->label('Créée le')->dateTime('d/m/Y H:i'),
                TextEntry::make('expires_at')->label('À payer avant')->dateTime('d/m/Y H:i')
                    ->visible(fn (Booking $record): bool => $record->status === BookingStatus::PendingPayment),
            ]),
            Section::make('Remboursement')->columnSpanFull()->columns(['default' => 2, 'lg' => 4])
                ->visible(fn (Booking $record): bool => $record->refund !== null)
                ->schema([
                    TextEntry::make('refund.amount')->label('À rendre au voyageur')->formatStateUsing(fn (int $state): string => Money::format($state)),
                    TextEntry::make('refund.fee_amount')->label('Frais retenus')->formatStateUsing(fn (int $state): string => Money::format($state)),
                    TextEntry::make('refund.reason')->label('Motif'),
                    TextEntry::make('refund.status')->label('État')->badge(),
                ]),
            RepeatableEntry::make('tickets')->label('Passagers')->columnSpanFull()->columns(['default' => 2, 'lg' => 5])->schema([
                TextEntry::make('passenger')->label('Nom')
                    ->state(fn (Ticket $record): string => $record->passenger_first_name.' '.$record->passenger_last_name),
                TextEntry::make('passenger_type')->label('Type'),
                TextEntry::make('seat_number')->label('Siège')->placeholder('Sans siège'),
                TextEntry::make('price')->label('Prix')->formatStateUsing(fn (int $state): string => Money::format($state)),
                TextEntry::make('status')->label('Billet')->badge(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('reference')->label('Référence')->searchable()->copyable(),
                TextColumn::make('customer.last_name')->label('Client')->searchable(['first_name', 'last_name'])
                    ->formatStateUsing(fn (Booking $record): string => $record->customer->first_name.' '.$record->customer->last_name),
                TextColumn::make('customer.phone')->label('Téléphone')->searchable(),
                CompanyField::column(),
                TextColumn::make('line')->label('Ligne')->state(fn (Booking $record): string => $record->departure->transportLine->label()),
                TextColumn::make('departure.departs_at')->label('Départ')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('total_amount')->label('Montant')->formatStateUsing(fn (int $state): string => Money::format($state))->sortable(),
                TextColumn::make('status')->label('État')->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->label('État')->options(BookingStatus::class),
                SelectFilter::make('channel')->label('Vente')->options(BookingChannel::class),
            ])
            ->recordActions([ViewAction::make()]);
    }

    /**
     * @return Builder<Booking>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->visibleTo(CurrentUser::get())
            ->with(['customer', 'company', 'departure.transportLine.originCity', 'departure.transportLine.destinationCity']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBookings::route('/'),
            'create' => SellTickets::route('/create'),
            'view' => ViewBooking::route('/{record}'),
        ];
    }
}
