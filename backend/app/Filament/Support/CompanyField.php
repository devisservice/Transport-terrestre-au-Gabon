<?php

namespace App\Filament\Support;

use App\Models\Company;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;

/**
 * Choix du transporteur, demandé uniquement à l'administrateur plateforme lors d'une création.
 * Pour le personnel, l'entreprise est toujours la sienne et n'apparaît pas dans le formulaire.
 */
class CompanyField
{
    public static function make(): Select
    {
        return Select::make('company_id')
            ->label('Transporteur')
            ->options(fn (): array => Company::query()->orderBy('name')->pluck('name', 'id')->all())
            ->required()
            ->searchable()
            ->live()
            ->columnSpanFull()
            ->visible(fn (?Model $record): bool => $record === null && CurrentUser::isPlatformAdmin());
    }

    public static function column(): TextColumn
    {
        return TextColumn::make('company.name')
            ->label('Transporteur')
            ->sortable()
            ->visible(fn (): bool => CurrentUser::isPlatformAdmin());
    }

    /**
     * Entreprise concernée par le formulaire : sert à limiter les listes de choix et l'unicité.
     */
    public static function targetId(Get $get, ?Model $record): ?int
    {
        $companyId = $record?->getAttribute('company_id') ?? CurrentUser::get()->company_id ?? $get('company_id');

        return blank($companyId) ? null : (int) $companyId;
    }
}
