<?php

namespace App\Models;

use App\Enums\IdentityDocumentType;
use App\Enums\PassengerType;
use App\Enums\TicketStatus;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Billet d'un passager, porteur du code présenté à l'embarquement (QR code).
 */
#[Fillable(['company_id', 'booking_id', 'departure_id', 'code', 'seat_number', 'passenger_first_name', 'passenger_last_name', 'passenger_phone', 'passenger_id_type', 'passenger_id_number', 'passenger_type', 'price', 'status', 'boarded_at', 'boarded_by_user_id'])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'seat_number' => 'integer',
            'price' => 'integer',
            'passenger_type' => PassengerType::class,
            'passenger_id_type' => IdentityDocumentType::class,
            'status' => TicketStatus::class,
            'boarded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * @return BelongsTo<Departure, $this>
     */
    public function departure(): BelongsTo
    {
        return $this->belongsTo(Departure::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function boardedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'boarded_by_user_id');
    }
}
