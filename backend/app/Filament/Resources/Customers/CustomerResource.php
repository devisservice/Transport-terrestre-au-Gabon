<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\BookingsRelationManager;
use App\Filament\Support\CurrentUser;
use App\Models\Customer;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Clients du transporteur et historique de leurs réservations.
 */
class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Exploitation';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'client';

    protected static ?string $pluralModelLabel = 'clients';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('first_name')->label('Prénom')->required()->maxLength(100),
            TextInput::make('last_name')->label('Nom')->required()->maxLength(100),
            TextInput::make('phone')->label('Téléphone')->disabled()->dehydrated(false)
                ->helperText('Identifie le client et lui permet de retrouver ses billets : non modifiable.'),
            TextInput::make('email')->label('Email')->email()->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('last_name')
            ->columns([
                TextColumn::make('last_name')->label('Nom')->searchable()->sortable(),
                TextColumn::make('first_name')->label('Prénom')->searchable()->sortable(),
                TextColumn::make('phone')->label('Téléphone')->searchable()->copyable(),
                TextColumn::make('email')->label('Email')->placeholder('—'),
                TextColumn::make('bookings_count')->label('Réservations')->sortable(),
                TextColumn::make('bookings_max_created_at')->label('Dernière')->dateTime('d/m/Y')->sortable(),
            ])
            ->recordActions([ViewAction::make()]);
    }

    /**
     * Customer est commun à tous les transporteurs : on ne garde que ceux qui ont réservé ici.
     * bookings est déjà limité à l'entreprise connectée par le scope multi-entreprise.
     *
     * @return Builder<Customer>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->when(! CurrentUser::isPlatformAdmin(), fn (Builder $query): Builder => $query->whereHas('bookings'))
            ->withCount('bookings')
            ->withMax('bookings', 'created_at');
    }

    public static function getRelations(): array
    {
        return [BookingsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'view' => ViewCustomer::route('/{record}'),
        ];
    }
}
