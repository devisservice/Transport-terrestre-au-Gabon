<?php

namespace App\Filament\Resources\TransportLines;

use App\Filament\Resources\TransportLines\Pages\ManageTransportLines;
use App\Filament\Support\CompanyField;
use App\Filament\Support\Money;
use App\Models\City;
use App\Models\TransportLine;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

/**
 * Gestion des lignes. Les droits viennent de TransportLinePolicy.
 */
class TransportLineResource extends Resource
{
    protected static ?string $model = TransportLine::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|UnitEnum|null $navigationGroup = 'Réseau';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'ligne';

    protected static ?string $pluralModelLabel = 'lignes';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            CompanyField::make(),
            Select::make('origin_city_id')->label('Ville de départ')->required()->searchable()->options(self::cities(...)),
            Select::make('destination_city_id')->label('Ville d\'arrivée')->required()->searchable()->options(self::cities(...))
                ->different('origin_city_id')
                ->unique(modifyRuleUsing: fn (Unique $rule, Get $get, ?TransportLine $record): Unique => $rule
                    ->where('company_id', CompanyField::targetId($get, $record))
                    ->where('origin_city_id', $get('origin_city_id')))
                ->validationMessages([
                    'different' => 'La ville d\'arrivée doit être différente de la ville de départ.',
                    'unique' => 'Cette ligne existe déjà.',
                ]),
            TextInput::make('base_price')->label('Prix adulte')->integer()->required()->minValue(100)->maxValue(1000000)->suffix('FCFA'),
            TextInput::make('vip_price')->label('Prix VIP')->integer()->minValue(100)->maxValue(1000000)->suffix('FCFA')
                ->helperText('Appliqué aux véhicules VIP. Vide : prix adulte normal.'),
            TextInput::make('distance_km')->label('Distance')->integer()->minValue(1)->maxValue(5000)->suffix('km'),
            TextInput::make('estimated_duration_minutes')->label('Durée estimée')->integer()->required()->minValue(10)->maxValue(2880)->suffix('min'),
            Toggle::make('is_active')->label('Ligne exploitée')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['originCity', 'destinationCity', 'company']))
            ->columns([
                TextColumn::make('originCity.name')->label('Départ')->searchable()->sortable(),
                TextColumn::make('destinationCity.name')->label('Arrivée')->searchable()->sortable(),
                CompanyField::column(),
                TextColumn::make('base_price')->label('Prix adulte')->formatStateUsing(fn (int $state): string => Money::format($state))->sortable(),
                TextColumn::make('vip_price')->label('Prix VIP')->formatStateUsing(fn (int $state): string => Money::format($state))->placeholder('—'),
                IconColumn::make('is_active')->label('Exploitée')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function cities(): array
    {
        return City::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTransportLines::route('/'),
        ];
    }
}
