<?php

namespace App\Filament\Resources\Users;

use App\Actions\User\SaveStaffUser;
use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Support\BusinessAction;
use App\Filament\Support\CompanyField;
use App\Filament\Support\CurrentUser;
use App\Filament\Support\PhoneField;
use App\Models\Agency;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

/**
 * Gestion des utilisateurs. Les droits viennent de UserPolicy.
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'utilisateur';

    protected static ?string $pluralModelLabel = 'utilisateurs';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            CompanyField::make(),
            TextInput::make('name')->label('Nom')->required()->maxLength(150),
            TextInput::make('email')->label('Email')->email()->required()->maxLength(255)->unique()
                // La connexion compare l'adresse en minuscules.
                ->mutateStateForValidationUsing(fn (?string $state): string => mb_strtolower((string) $state))
                ->dehydrateStateUsing(fn (?string $state): string => mb_strtolower((string) $state)),
            PhoneField::make('phone'),
            TextInput::make('password')->label('Mot de passe')->password()->revealable()
                ->rule(Password::min(8)->letters()->numbers())
                ->required(fn (?User $record): bool => $record === null)
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->helperText(fn (?User $record): string => $record === null ? '8 caractères minimum, avec lettres et chiffres.' : 'Laisser vide pour ne pas le changer.'),
            Select::make('role')->label('Rôle')->required()->live()
                ->options(collect(UserRole::staffRoles())->mapWithKeys(fn (UserRole $role): array => [$role->value => $role->label()])->all()),
            Select::make('agency_id')->label('Agence')->required()
                ->options(fn (Get $get, ?User $record): array => Agency::query()->where('company_id', CompanyField::targetId($get, $record))->orderBy('name')->pluck('name', 'id')->all())
                ->visible(fn (Get $get): bool => $get('role') === UserRole::AgencyAgent->value),
            Toggle::make('is_active')->label('Compte actif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['roles', 'agency', 'company']))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nom')->searchable()->sortable(),
                TextColumn::make('email')->label('Email')->searchable(),
                CompanyField::column(),
                TextColumn::make('role')->label('Rôle')->badge()
                    ->state(fn (User $record): ?string => UserRole::tryFrom((string) $record->roles->first()?->name)?->label()),
                TextColumn::make('agency.name')->label('Agence')->placeholder('Toutes'),
                IconColumn::make('two_factor')->label('Double auth.')->boolean()->state(fn (User $record): bool => $record->hasTwoFactor()),
                IconColumn::make('is_active')->label('Actif')->boolean(),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, User $record): array => [...$data, 'role' => $record->roles->first()?->name])
                    ->using(fn (User $record, array $data): User => BusinessAction::run(
                        fn (): User => app(SaveStaffUser::class)->update(CurrentUser::get(), $record, $data),
                    )),
                // Téléphone perdu : l'utilisateur devra reconfigurer son application à la prochaine connexion.
                Action::make('resetTwoFactor')
                    ->label('Réinitialiser la double auth.')
                    ->icon(Heroicon::OutlinedKey)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('À utiliser si la personne a perdu son téléphone. Vérifiez son identité avant de continuer.')
                    ->authorize('update')
                    ->visible(fn (User $record): bool => $record->hasTwoFactor() && ! $record->is(CurrentUser::get()))
                    ->action(function (User $record): void {
                        $record->saveAppAuthenticationSecret(null);
                        $record->saveAppAuthenticationRecoveryCodes(null);
                        $record->tokens()->delete();

                        Notification::make()->success()->title('Double authentification réinitialisée')->send();
                    }),
            ]);
    }

    /**
     * Le modèle User n'a pas de scope global : l'isolation par transporteur est explicite ici.
     * Les administrateurs plateforme ne se gèrent pas depuis cet écran.
     *
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        $actor = CurrentUser::get();

        return parent::getEloquentQuery()
            ->whereNotNull('company_id')
            ->when(! $actor->isPlatformAdmin(), fn (Builder $query): Builder => $query->where('company_id', $actor->company_id));
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}
