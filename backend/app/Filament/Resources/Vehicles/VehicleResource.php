<?php

namespace App\Filament\Resources\Vehicles;

use App\Enums\VehicleClass;
use App\Enums\VehicleStatus;
use App\Filament\Resources\Vehicles\Pages\ManageVehicles;
use App\Filament\Support\CompanyField;
use App\Models\Vehicle;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

/**
 * Gestion des véhicules. Les droits viennent de VehiclePolicy.
 */
class VehicleResource extends Resource
{
    protected static ?string $model = Vehicle::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = 'Réseau';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'véhicule';

    protected static ?string $pluralModelLabel = 'véhicules';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            CompanyField::make(),
            TextInput::make('registration_number')->label('Immatriculation')->required()->maxLength(20)
                ->unique(modifyRuleUsing: fn (Unique $rule, Get $get, ?Vehicle $record): Unique => $rule->where('company_id', CompanyField::targetId($get, $record))),
            TextInput::make('seat_count')->label('Nombre de places')->integer()->required()->minValue(1)->maxValue(100),
            TextInput::make('brand')->label('Marque')->maxLength(60),
            TextInput::make('model')->label('Modèle')->maxLength(60),
            Select::make('vehicle_class')->label('Catégorie')->options(VehicleClass::class)->default(VehicleClass::Standard)->required(),
            Select::make('status')->label('État')->options(VehicleStatus::class)->default(VehicleStatus::Active)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('company'))
            ->defaultSort('registration_number')
            ->columns([
                TextColumn::make('registration_number')->label('Immatriculation')->searchable()->sortable(),
                CompanyField::column(),
                TextColumn::make('brand')->label('Marque')->placeholder('—'),
                TextColumn::make('model')->label('Modèle')->placeholder('—'),
                TextColumn::make('seat_count')->label('Places')->numeric()->sortable(),
                TextColumn::make('vehicle_class')->label('Catégorie')->badge(),
                TextColumn::make('status')->label('État')->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->label('État')->options(VehicleStatus::class),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageVehicles::route('/'),
        ];
    }
}
