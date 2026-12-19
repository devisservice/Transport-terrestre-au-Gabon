<?php

namespace App\Models;

use App\Enums\DepartureStatus;
use App\Enums\PassengerType;
use App\Enums\TicketStatus;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\DepartureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Départ daté sur une ligne : l'unité réservable.
 */
#[Fillable(['company_id', 'transport_line_id', 'vehicle_id', 'departure_agency_id', 'departs_at', 'price', 'seat_count', 'status', 'cancelled_at'])]
class Departure extends Model
{
    /** @use HasFactory<DepartureFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'departs_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'price' => 'integer',
            'seat_count' => 'integer',
            'status' => DepartureStatus::class,
        ];
    }

    /**
     * @return BelongsTo<TransportLine, $this>
     */
    public function transportLine(): BelongsTo
    {
        return $this->belongsTo(TransportLine::class);
    }

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * @return BelongsTo<Agency, $this>
     */
    public function departureAgency(): BelongsTo
    {
        return $this->belongsTo(Agency::class, 'departure_agency_id');
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * Billets non annulés, bébés sans siège compris (liste des passagers).
     *
     * @return HasMany<Ticket, $this>
     */
    public function activeTickets(): HasMany
    {
        return $this->tickets()->where('status', '!=', TicketStatus::Cancelled);
    }

    /**
     * Billets qui occupent un siège : les bébés, transportés sans siège, n'en font pas partie.
     *
     * @return HasMany<Ticket, $this>
     */
    public function seatedTickets(): HasMany
    {
        return $this->activeTickets()->whereNotNull('seat_number');
    }

    /**
     * Départs encore ouverts à la vente : programmés et dont la vente n'est pas close.
     */
    #[Scope]
    protected function openForSale(Builder $query): Builder
    {
        return $query
            ->where('status', DepartureStatus::Scheduled)
            ->where('departs_at', '>', now()->addMinutes((int) config('booking.sales_close_minutes_before_departure')));
    }

    /**
     * La vente est-elle encore ouverte pour ce départ ?
     */
    public function isOpenForSale(): bool
    {
        return $this->status === DepartureStatus::Scheduled
            && $this->departs_at->isAfter(now()->addMinutes((int) config('booking.sales_close_minutes_before_departure')));
    }

    /**
     * Prix d'un passager. Adulte : plein tarif ; enfant : réduction configurée ; bébé : gratuit.
     */
    public function priceFor(PassengerType $type): int
    {
        return match ($type) {
            PassengerType::Adult => $this->price,
            PassengerType::Child => (int) round($this->price * (100 - (int) config('booking.child_discount_percent')) / 100),
            PassengerType::Infant => 0,
        };
    }

    /**
     * Numéros de sièges encore libres.
     *
     * @return list<int>
     */
    public function freeSeats(): array
    {
        return array_values(array_diff(range(1, $this->seat_count), $this->seatedTickets()->pluck('seat_number')->all()));
    }
}
