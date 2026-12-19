<?php

namespace App\Http\Resources\V1;

use App\Models\Refund;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Remboursement dû ou rendu à un voyageur.
 *
 * @mixin Refund
 */
class RefundResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount' => $this->amount,
            'fee_amount' => $this->fee_amount,
            'currency' => 'XAF',
            'reason' => $this->reason->value,
            'reason_label' => $this->reason->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'paid_by' => $this->whenLoaded('paidBy', fn (): ?string => $this->paidBy?->name),
            'booking' => BookingResource::make($this->whenLoaded('booking')),
        ];
    }
}
