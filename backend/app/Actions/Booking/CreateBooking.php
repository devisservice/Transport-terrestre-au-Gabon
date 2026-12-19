<?php

namespace App\Actions\Booking;

use App\Enums\BookingChannel;
use App\Enums\BookingStatus;
use App\Enums\PassengerType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TicketStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Departure;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Crée une réservation et ses billets sans jamais vendre deux fois le même siège.
 *
 * Protection en deux niveaux :
 *  1. verrou de ligne (SELECT ... FOR UPDATE) sur le départ : les réservations concurrentes
 *     d'un même départ s'exécutent l'une après l'autre ;
 *  2. index unique partiel (departure_id, seat_number) sur les billets non annulés :
 *     filet de sécurité au niveau de la base si le verrou était contourné.
 */
class CreateBooking
{
    public function __construct(private GenerateBookingReference $generateReference) {}

    /**
     * @param  array{phone: string, first_name: string, last_name: string, email?: string|null}  $customerData
     * @param  list<array{first_name: string, last_name: string, phone?: string|null, id_type?: string|null, id_number?: string|null, type?: string|null, seat_number?: int|null}>  $passengers
     * @param  User|null  $seller  Agent qui vend en agence (null = vente en ligne)
     */
    public function handle(Departure $departure, array $customerData, array $passengers, ?User $seller = null): Booking
    {
        $channel = $seller === null ? BookingChannel::Online : BookingChannel::Agency;

        try {
            return DB::transaction(function () use ($departure, $customerData, $passengers, $seller, $channel): Booking {
                /** @var Departure $lockedDeparture */
                $lockedDeparture = Departure::withoutGlobalScopes()->lockForUpdate()->findOrFail($departure->id);

                if (! $lockedDeparture->isOpenForSale() || ! $lockedDeparture->company->is_active) {
                    throw BookingException::departureClosedForSale();
                }

                $this->ensureInfantsAreAccompanied($passengers);

                $seatNumbers = $this->assignSeats($lockedDeparture, $passengers);
                $customer = $this->upsertCustomer($customerData);
                $prices = array_map(fn (array $passenger): int => $lockedDeparture->priceFor($this->typeOf($passenger)), $passengers);

                $booking = Booking::withoutGlobalScopes()->create([
                    'company_id' => $lockedDeparture->company_id,
                    'departure_id' => $lockedDeparture->id,
                    'customer_id' => $customer->id,
                    'agency_id' => $seller?->agency_id,
                    'created_by_user_id' => $seller?->id,
                    'reference' => $this->generateReference->handle(),
                    'channel' => $channel,
                    'status' => $channel === BookingChannel::Agency ? BookingStatus::Confirmed : BookingStatus::PendingPayment,
                    'total_amount' => array_sum($prices),
                    'expires_at' => $channel === BookingChannel::Online ? now()->addMinutes((int) config('booking.payment_hold_minutes')) : null,
                    'confirmed_at' => $channel === BookingChannel::Agency ? now() : null,
                ]);

                foreach ($passengers as $index => $passenger) {
                    $booking->tickets()->create([
                        'company_id' => $lockedDeparture->company_id,
                        'departure_id' => $lockedDeparture->id,
                        'code' => Str::random(32),
                        'seat_number' => $seatNumbers[$index],
                        'passenger_first_name' => $passenger['first_name'],
                        'passenger_last_name' => $passenger['last_name'],
                        'passenger_phone' => $passenger['phone'] ?? null,
                        'passenger_id_type' => $passenger['id_type'] ?? null,
                        'passenger_id_number' => $passenger['id_number'] ?? null,
                        'passenger_type' => $this->typeOf($passenger),
                        'price' => $prices[$index],
                        'status' => $channel === BookingChannel::Agency ? TicketStatus::Valid : TicketStatus::Reserved,
                    ]);
                }

                if ($channel === BookingChannel::Agency) {
                    $booking->payments()->create([
                        'company_id' => $lockedDeparture->company_id,
                        'received_by_user_id' => $seller?->id,
                        'method' => PaymentMethod::Cash,
                        'status' => PaymentStatus::Succeeded,
                        'amount' => $booking->total_amount,
                        'paid_at' => now(),
                    ]);
                }

                return $booking->load(['tickets', 'customer', 'departure.transportLine.originCity', 'departure.transportLine.destinationCity']);
            });
        } catch (UniqueConstraintViolationException) {
            throw BookingException::seatsUnavailable();
        }
    }

    /**
     * Chaque bébé voyage sur les genoux d'un adulte de la même réservation.
     *
     * @param  list<array{type?: string|null}>  $passengers
     */
    private function ensureInfantsAreAccompanied(array $passengers): void
    {
        $types = array_map($this->typeOf(...), $passengers);

        if (count(array_keys($types, PassengerType::Infant, true)) > count(array_keys($types, PassengerType::Adult, true))) {
            throw BookingException::infantWithoutAdult();
        }
    }

    /**
     * Valide les sièges demandés et attribue automatiquement les plus petits numéros libres aux autres passagers.
     * Les bébés voyagent sans siège (null).
     *
     * @param  list<array{type?: string|null, seat_number?: int|null}>  $passengers
     * @return list<int|null>
     */
    private function assignSeats(Departure $departure, array $passengers): array
    {
        /** @var list<int> $takenSeats */
        $takenSeats = $departure->seatedTickets()->withoutGlobalScopes()->pluck('seat_number')->map(fn (mixed $seat): int => (int) $seat)->all();

        $seatedPassengers = array_filter($passengers, fn (array $passenger): bool => $this->typeOf($passenger)->needsSeat());
        $requestedSeats = [];

        foreach ($seatedPassengers as $passenger) {
            if (isset($passenger['seat_number'])) {
                $requestedSeats[] = (int) $passenger['seat_number'];
            }
        }

        if (count($requestedSeats) !== count(array_unique($requestedSeats))) {
            throw BookingException::duplicateSeat();
        }

        foreach ($requestedSeats as $seat) {
            if ($seat < 1 || $seat > $departure->seat_count) {
                throw BookingException::invalidSeat($seat, $departure->seat_count);
            }
        }

        $conflicts = array_values(array_intersect($requestedSeats, $takenSeats));

        if ($conflicts !== []) {
            throw BookingException::seatsUnavailable($conflicts);
        }

        $freeSeats = array_values(array_diff(range(1, $departure->seat_count), $takenSeats, $requestedSeats));

        if (count($seatedPassengers) - count($requestedSeats) > count($freeSeats)) {
            throw BookingException::notEnoughSeats($departure->seat_count - count($takenSeats));
        }

        $assigned = [];

        foreach ($passengers as $passenger) {
            $assigned[] = match (true) {
                ! $this->typeOf($passenger)->needsSeat() => null,
                isset($passenger['seat_number']) => (int) $passenger['seat_number'],
                default => array_shift($freeSeats),
            };
        }

        return $assigned;
    }

    /**
     * Le voyageur est identifié par son téléphone ; ses nom et email sont mis à jour à chaque achat.
     *
     * @param  array{phone: string, first_name: string, last_name: string, email?: string|null}  $customerData
     */
    private function upsertCustomer(array $customerData): Customer
    {
        return Customer::updateOrCreate(
            ['phone' => $customerData['phone']],
            [
                'first_name' => $customerData['first_name'],
                'last_name' => $customerData['last_name'],
                'email' => $customerData['email'] ?? null,
            ],
        );
    }

    /**
     * @param  array{type?: string|null}  $passenger
     */
    private function typeOf(array $passenger): PassengerType
    {
        return PassengerType::tryFrom($passenger['type'] ?? '') ?? PassengerType::Adult;
    }
}
