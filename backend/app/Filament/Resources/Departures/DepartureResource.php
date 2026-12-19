<?php

namespace App\Filament\Resources\Departures;

use App\Enums\DepartureStatus;
use App\Enums\VehicleStatus;
use App\Filament\Resources\Departures\Pages\ListDepartures;
use App\Filament\Resources\Departures\Pages\ViewDeparture;
use App\Filament\Resources\Departures\RelationManagers\TicketsRelationManager;
use App\Filament\Support\CompanyField;
use App\Filament\Support\Money;
use App\Models\Agency;
use App\Models\Departure;
use App\Models\TransportLine;
use App\Models\Vehicle;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Départs : programmation, suivi, liste des passagers et embarquement.
 */
class DepartureResource extends Resource
{
    protected static ?string $model = Departure::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Exploitation';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'départ';

    protected static ?string $pluralModelLabel = 'départs';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            ...self::assignmentFields(),
            DateTimePicker::make('departs_at')->label('Date et heure de départ')->seconds(false)->required()->after('now')
                ->validationMessages(['after' => 'Le départ doit être dans le futur.']),
            self::priceField()->required(fn (?Departure $record): bool => $record !== null),
        ]);
    }

    /**
     * Champs communs à la création d'un départ et à la génération d'une série.
     *
     * @return list<Component>
     */
    public static function assignmentFields(): array
    {
        return [
            CompanyField::make(),
            Select::make('transport_line_id')->label('Ligne')->required()->searchable()
                ->options(fn (Get $get, ?Departure $record): array => self::lines(CompanyField::targetId($get, $record)))
                ->disabled(fn (?Departure $record): bool => $record !== null)
                ->dehydrated(fn (?Departure $record): bool => $record === null),
            Select::make('vehicle_id')->label('Véhicule')->searchable()->live()
                ->options(fn (Get $get, ?Departure $record): array => self::vehicles(CompanyField::targetId($get, $record), $record?->vehicle_id))
                ->helperText('Peut être affecté plus tard.'),
            TextInput::make('seat_count')->label('Nombre de places')->integer()->required()->minValue(1)->maxValue(100)
                ->visible(fn (Get $get): bool => blank($get('vehicle_id'))),
            Select::make('departure_agency_id')->label('Agence de départ')->searchable()
                ->options(fn (Get $get, ?Departure $record): array => Agency::query()
                    ->where('company_id', CompanyField::targetId($get, $record))
                    ->orderBy('name')->pluck('name', 'id')->all()),
        ];
    }

    public static function priceField(): TextInput
    {
        return TextInput::make('price')->label('Prix adulte')->integer()->minValue(100)->maxValue(1000000)->suffix('FCFA')
            ->helperText(fn (?Departure $record): ?string => $record === null ? 'Vide : prix de la ligne (prix VIP si le véhicule est VIP).' : null);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Départ')->columnSpanFull()->columns(['default' => 2, 'lg' => 4])->schema([
                TextEntry::make('line')->label('Ligne')->state(fn (Departure $record): string => $record->transportLine->label()),
                TextEntry::make('departs_at')->label('Départ')->dateTime('d/m/Y H:i'),
                TextEntry::make('status')->label('État')->badge(),
                TextEntry::make('price')->label('Prix adulte')->formatStateUsing(fn (int $state): string => Money::format($state)),
                TextEntry::make('vehicle.registration_number')->label('Véhicule')->placeholder('Non affecté'),
                TextEntry::make('departureAgency.name')->label('Agence de départ')->placeholder('—'),
                TextEntry::make('occupancy')->label('Places vendues')
                    ->state(fn (Departure $record): string => $record->seatedTickets()->count().' / '.$record->seat_count),
                TextEntry::make('sales')->label('Ventes')->badge()
                    ->state(fn (Departure $record): string => $record->isOpenForSale() ? 'Ouvertes' : 'Fermées')
                    ->color(fn (string $state): string => $state === 'Ouvertes' ? 'success' : 'gray'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('departs_at')
            ->columns(self::columns())
            ->filters([
                Filter::make('upcoming')->label('À venir seulement')->toggle()->default()
                    ->query(fn (Builder $query): Builder => $query->where('departs_at', '>=', now()->startOfDay())),
                Filter::make('day')
                    ->schema([DatePicker::make('date')->label('Jour')])
                    ->query(fn (Builder $query, array $data): Builder => $query->when($data['date'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('departs_at', $date)))
                    ->indicateUsing(fn (array $data): ?string => filled($data['date'] ?? null) ? 'Jour : '.date('d/m/Y', (int) strtotime($data['date'])) : null),
                SelectFilter::make('status')->label('État')->options(DepartureStatus::class),
            ])
            ->recordActions([ViewAction::make()]);
    }

    /**
     * @return list<TextColumn>
     */
    public static function columns(): array
    {
        return [
            TextColumn::make('departs_at')->label('Départ')->dateTime('d/m/Y H:i')->sortable(),
            TextColumn::make('line')->label('Ligne')->state(fn (Departure $record): string => $record->transportLine->label()),
            CompanyField::column(),
            TextColumn::make('vehicle.registration_number')->label('Véhicule')->placeholder('Non affecté'),
            TextColumn::make('seated_tickets_count')->label('Vendues')
                ->formatStateUsing(fn (int $state, Departure $record): string => $state.' / '.$record->seat_count),
            TextColumn::make('price')->label('Prix')->formatStateUsing(fn (int $state): string => Money::format($state)),
            TextColumn::make('status')->label('État')->badge(),
        ];
    }

    /**
     * @return Builder<Departure>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['transportLine.originCity', 'transportLine.destinationCity', 'vehicle', 'company'])
            ->withCount('seatedTickets');
    }

    public static function getRelations(): array
    {
        return [TicketsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDepartures::route('/'),
            'view' => ViewDeparture::route('/{record}'),
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function lines(?int $companyId): array
    {
        return TransportLine::query()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->with(['originCity', 'destinationCity'])
            ->get()
            ->mapWithKeys(fn (TransportLine $line): array => [$line->id => $line->label()])
            ->all();
    }

    /**
     * Véhicules en service, plus celui déjà affecté au départ modifié.
     *
     * @return array<int, string>
     */
    private static function vehicles(?int $companyId, ?int $currentVehicleId): array
    {
        return Vehicle::query()
            ->where('company_id', $companyId)
            ->where(fn (Builder $query): Builder => $query->where('status', VehicleStatus::Active)->orWhere('id', $currentVehicleId))
            ->orderBy('registration_number')
            ->get()
            ->mapWithKeys(fn (Vehicle $vehicle): array => [
                $vehicle->id => "{$vehicle->registration_number} — {$vehicle->seat_count} places, {$vehicle->vehicle_class->label()}",
            ])
            ->all();
    }
}
