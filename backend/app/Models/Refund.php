<?php

namespace App\Models;

use App\Enums\RefundReason;
use App\Enums\RefundStatus;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\RefundFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Remboursement dû à un voyageur après l'annulation d'une réservation payée.
 */
#[Fillable(['company_id', 'booking_id', 'paid_by_user_id', 'amount', 'fee_amount', 'reason', 'status', 'paid_at'])]
class Refund extends Model
{
    /** @use HasFactory<RefundFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'fee_amount' => 'integer',
            'reason' => RefundReason::class,
            'status' => RefundStatus::class,
            'paid_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by_user_id');
    }
}
