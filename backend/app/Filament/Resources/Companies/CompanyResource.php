<?php

namespace App\Filament\Resources\Companies;

use App\Actions\Company\SaveCompany;
use App\Filament\Resources\Companies\Pages\ManageCompanies;
use App\Filament\Support\PhoneField;
use App\Models\Company;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Gestion des transporteurs. Les droits viennent de CompanyPolicy.
 */
class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'transporteur';

    protected static ?string $pluralModelLabel = 'transporteurs';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nom commercial')->required()->maxLength(150),
            TextInput::make('legal_name')->label('Raison sociale')->maxLength(150),
            TextInput::make('tax_id')->label('NIF')->required()->maxLength(50),
            TextInput::make('rccm')->label('RCCM')->required()->maxLength(50),
            PhoneField::make('phone'),
            TextInput::make('email')->label('Email')->email()->maxLength(255),
            FileUpload::make('logo_path')->label('Logo')->required()
                ->image()->acceptedFileTypes(['image/png', 'image/jpeg'])->maxSize(2048)
                ->automaticallyResizeImagesMode('contain')->automaticallyResizeImagesToWidth('800')->automaticallyResizeImagesToHeight('800')
                ->disk('public')->directory('company-logos')->visibility('public')
                ->helperText('PNG ou JPG, 2 Mo maximum. Imprimé sur les billets.'),
            Textarea::make('ticket_terms')->label('Conditions imprimées sur le billet')->rows(4)->maxLength(1000),
            Toggle::make('is_active')->label('Transporteur actif')->default(true)
                ->helperText('Désactivé : ses ventes sont fermées.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                ImageColumn::make('logo_path')->label('Logo')->disk('public'),
                TextColumn::make('name')->label('Nom')->searchable()->sortable(),
                TextColumn::make('tax_id')->label('NIF')->searchable()->placeholder('—'),
                TextColumn::make('rccm')->label('RCCM')->placeholder('—'),
                TextColumn::make('phone')->label('Téléphone')->placeholder('—'),
                IconColumn::make('is_active')->label('Actif')->boolean(),
            ])
            ->recordActions([
                EditAction::make()->using(fn (Company $record, array $data): Company => app(SaveCompany::class)->handle($record, $data, null)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCompanies::route('/'),
        ];
    }
}
