<?php

namespace App\Filament\Resources\Agencies;

use App\Filament\Resources\Agencies\Pages\ManageAgencies;
use App\Filament\Support\CompanyField;
use App\Filament\Support\PhoneField;
use App\Models\Agency;
use App\Models\City;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Gestion des agences. Les droits viennent de AgencyPolicy.
 */
class AgencyResource extends Resource
{
    protected static ?string $model = Agency::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Réseau';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'agence';

    protected static ?string $pluralModelLabel = 'agences';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            CompanyField::make(),
            TextInput::make('name')->label('Nom')->required()->maxLength(150),
            Select::make('city_id')->label('Ville')->required()->searchable()
                ->options(fn (): array => City::query()->orderBy('name')->pluck('name', 'id')->all()),
            TextInput::make('address')->label('Adresse')->maxLength(255),
            PhoneField::make('phone'),
            Toggle::make('is_active')->label('Agence ouverte')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['city', 'company']))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nom')->searchable()->sortable(),
                CompanyField::column(),
                TextColumn::make('city.name')->label('Ville')->sortable(),
                TextColumn::make('phone')->label('Téléphone')->placeholder('—'),
                IconColumn::make('is_active')->label('Ouverte')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAgencies::route('/'),
        ];
    }
}
