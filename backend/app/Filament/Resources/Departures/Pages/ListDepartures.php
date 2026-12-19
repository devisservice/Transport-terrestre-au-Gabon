<?php

namespace App\Filament\Resources\Departures\Pages;

use App\Actions\Departure\CreateDeparture;
use App\Actions\Departure\GenerateDepartures;
use App\Filament\Resources\Departures\DepartureResource;
use App\Filament\Support\BusinessAction;
use App\Models\Departure;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;

class ListDepartures extends ListRecords
{
    private const MAX_PERIOD_DAYS = 92;

    protected static string $resource = DepartureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->generateAction(),
            CreateAction::make()->label('Ajouter un départ')->createAnother(false)
                ->using(fn (array $data): Departure => BusinessAction::run(
                    fn (): Departure => app(CreateDeparture::class)->handle($data),
                )),
        ];
    }

    private function generateAction(): Action
    {
        return Action::make('generate')
            ->label('Programmer une série')
            ->color('gray')
            ->authorize(fn (): bool => DepartureResource::canCreate())
            ->modalDescription('Crée les départs réguliers d\'une période. Les départs déjà programmés sont ignorés.')
            ->modalSubmitActionLabel('Créer les départs')
            ->schema([
                ...DepartureResource::assignmentFields(),
                DepartureResource::priceField(),
                DatePicker::make('start_date')->label('Du')->required()->default(now()->toDateString())->afterOrEqual('today')->live(),
                DatePicker::make('end_date')->label('Au')->required()->afterOrEqual('start_date')
                    ->rule(fn (Get $get) => function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                        if (filled($get('start_date')) && CarbonImmutable::parse($get('start_date'))->diffInDays(CarbonImmutable::parse((string) $value)) > self::MAX_PERIOD_DAYS) {
                            $fail('La période ne peut pas dépasser '.self::MAX_PERIOD_DAYS.' jours.');
                        }
                    }),
                CheckboxList::make('days_of_week')->label('Jours')->required()->columns(4)->bulkToggleable()
                    ->options([1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche']),
                Repeater::make('times')->label('Heures de départ')->required()->minItems(1)->maxItems(12)
                    ->addActionLabel('Ajouter une heure')
                    ->simple(TimePicker::make('time')->seconds(false)->required()->distinct()),
            ])
            ->action(function (array $data): void {
                $data['times'] = array_map(fn (string $time): string => substr($time, 0, 5), array_values($data['times']));

                $result = BusinessAction::run(fn (): array => app(GenerateDepartures::class)->handle($data));

                Notification::make()->success()
                    ->title($result['created'].' départ(s) créé(s)')
                    ->body($result['skipped'] > 0 ? $result['skipped'].' départ(s) existaient déjà.' : null)
                    ->send();
            });
    }
}
