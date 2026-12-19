<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Actions\Booking\CreateBooking;
use App\Enums\IdentityDocumentType;
use App\Enums\PassengerType;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Support\BusinessAction;
use App\Filament\Support\CurrentUser;
use App\Filament\Support\Money;
use App\Filament\Support\PhoneField;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Departure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

/**
 * Vente au guichet, payée en espèces. Les règles (sièges, tarifs, fermeture des ventes)
 * restent dans l'action CreateBooking, partagée avec l'API.
 */
class SellTickets extends CreateRecord
{
    protected static string $resource = BookingResource::class;

    protected static ?string $title = 'Vendre un billet';

    protected static ?string $breadcrumb = 'Vente';

    protected static bool $canCreateAnother = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Voyage')->columnSpanFull()->columns(2)->schema([
                DatePicker::make('travel_date')->label('Jour du voyage')->required()->live()->dehydrated(false)
                    ->default(fn (): string => $this->requestedDeparture()?->departs_at->toDateString() ?? now()->toDateString())
                    ->minDate(today())
                    ->afterStateUpdated(fn (Set $set) => $set('departure_id', null)),
                Select::make('departure_id')->label('Départ')->required()->live()
                    ->default(fn (): ?int => $this->requestedDeparture()?->id)
                    ->options(fn (Get $get): array => $this->departureOptions($get('travel_date')))
                    ->noOptionsMessage('Aucun départ ouvert à la vente ce jour-là.'),
            ]),
            Section::make('Client')->description('Personne à contacter au sujet de la réservation.')->columnSpanFull()->columns(2)->schema([
                PhoneField::make('customer.phone')->required()->live(onBlur: true)
                    ->afterStateUpdated(fn (?string $state, Get $get, Set $set) => $this->fillKnownCustomer($state, $get, $set)),
                TextInput::make('customer.email')->label('Email (facultatif)')->email()->maxLength(255),
                TextInput::make('customer.first_name')->label('Prénom')->required()->maxLength(100),
                TextInput::make('customer.last_name')->label('Nom')->required()->maxLength(100),
            ]),
            Repeater::make('passengers')->label('Passagers')->columnSpanFull()->columns(['default' => 1, 'md' => 2, 'lg' => 3])
                ->minItems(1)->maxItems((int) config('booking.max_passengers_per_booking'))
                ->addActionLabel('Ajouter un passager')
                ->reorderable(false)
                ->live()
                ->schema([
                    Select::make('type')->label('Type')->required()->live()->selectablePlaceholder(false)
                        ->default(PassengerType::Adult->value)
                        ->options($this->enumOptions(PassengerType::cases())),
                    TextInput::make('first_name')->label('Prénom')->required()->maxLength(100),
                    TextInput::make('last_name')->label('Nom')->required()->maxLength(100),
                    Select::make('id_type')->label('Pièce d\'identité')
                        ->options($this->enumOptions(IdentityDocumentType::cases()))
                        ->required(fn (Get $get): bool => $get('type') === PassengerType::Adult->value),
                    TextInput::make('id_number')->label('Numéro de la pièce')->maxLength(50)
                        ->required(fn (Get $get): bool => $get('type') === PassengerType::Adult->value),
                    Select::make('seat_number')->label('Siège')->placeholder('Attribution automatique')->searchable()
                        ->options(fn (Get $get): array => $this->seatOptions($get('../../departure_id')))
                        ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                        ->visible(fn (Get $get): bool => $get('type') !== PassengerType::Infant->value),
                ]),
            TextEntry::make('total')->label('Total à encaisser')->columnSpanFull()->size('lg')->weight('bold')->color('primary')
                ->state(fn (Get $get): string => $this->total($get('departure_id'), $get('passengers') ?? [])),
        ]);
    }

    protected function handleRecordCreation(array $data): Model
    {
        $departure = Departure::query()->findOrFail($data['departure_id']);

        return BusinessAction::run(fn (): Booking => app(CreateBooking::class)->handle(
            $departure,
            $data['customer'],
            array_values($data['passengers']),
            CurrentUser::get(),
        ));
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Encaisser et émettre les billets');
    }

    protected function getCreatedNotificationTitle(): string
    {
        return 'Vente enregistrée';
    }

    protected function getRedirectUrl(): string
    {
        return BookingResource::getUrl('view', ['record' => $this->getRecord()]);
    }

    /**
     * Départ choisi depuis l'écran d'un départ (?departure=12).
     */
    private function requestedDeparture(): ?Departure
    {
        $id = request()->integer('departure');

        return $id > 0 ? Departure::query()->openForSale()->find($id) : null;
    }

    /**
     * @return array<int, string>
     */
    private function departureOptions(?string $date): array
    {
        if (blank($date)) {
            return [];
        }

        return Departure::query()
            ->openForSale()
            ->whereDate('departs_at', $date)
            ->with(['transportLine.originCity', 'transportLine.destinationCity'])
            ->withCount('seatedTickets')
            ->orderBy('departs_at')
            ->get()
            ->mapWithKeys(fn (Departure $departure): array => [
                $departure->id => sprintf(
                    '%s — %s — %s — %d place(s)',
                    $departure->departs_at->format('H:i'),
                    $departure->transportLine->label(),
                    Money::format($departure->price),
                    $departure->seat_count - $departure->seated_tickets_count,
                ),
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function seatOptions(mixed $departureId): array
    {
        $seats = blank($departureId) ? [] : (Departure::query()->find($departureId)?->freeSeats() ?? []);

        return array_combine($seats, array_map(fn (int $seat): string => 'Siège '.$seat, $seats));
    }

    /**
     * @param  array<array<string, mixed>>  $passengers
     */
    private function total(mixed $departureId, array $passengers): string
    {
        $departure = blank($departureId) ? null : Departure::query()->find($departureId);

        if ($departure === null) {
            return 'Choisissez un départ';
        }

        return Money::format(array_sum(array_map(
            fn (array $passenger): int => $departure->priceFor(PassengerType::tryFrom((string) ($passenger['type'] ?? '')) ?? PassengerType::Adult),
            $passengers,
        )));
    }

    /**
     * Préremplit le nom d'un client connu. Limité aux clients de l'entreprise : un transporteur
     * ne doit pas découvrir l'identité d'un client d'un concurrent à partir de son numéro.
     */
    private function fillKnownCustomer(?string $phone, Get $get, Set $set): void
    {
        if (blank($phone) || filled($get('customer.last_name'))) {
            return;
        }

        $customer = Customer::query()->where('phone', str_replace(' ', '', $phone))->whereHas('bookings')->first();

        if ($customer !== null) {
            $set('customer.first_name', $customer->first_name);
            $set('customer.last_name', $customer->last_name);
            $set('customer.email', $customer->email);
        }
    }

    /**
     * Valeurs simples (et non enums) : les actions métier attendent des chaînes, comme depuis l'API.
     *
     * @param  list<PassengerType|IdentityDocumentType>  $cases
     * @return array<string, string>
     */
    private function enumOptions(array $cases): array
    {
        return collect($cases)->mapWithKeys(fn (PassengerType|IdentityDocumentType $case): array => [$case->value => $case->label()])->all();
    }
}
