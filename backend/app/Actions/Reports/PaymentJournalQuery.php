<?php

namespace App\Actions\Reports;

use App\Actions\Reports\Data\ReportFilters;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;

/**
 * Journal des paiements encaissés sur une période (le plus récent en premier).
 * Requête partagée par l'endpoint JSON paginé et l'export Excel.
 */
class PaymentJournalQuery
{
    /**
     * @return Builder<Payment>
     */
    public function handle(ReportFilters $filters): Builder
    {
        return Payment::query()
            ->select('payments.*')
            ->join('bookings', 'bookings.id', '=', 'payments.booking_id')
            ->join('departures', 'departures.id', '=', 'bookings.departure_id')
            ->whereNotNull('payments.paid_at')
            ->whereBetween('payments.paid_at', [$filters->from, $filters->to])
            ->when($filters->companyId !== null, fn (Builder $query) => $query->where('payments.company_id', $filters->companyId))
            ->when($filters->agencyId !== null, fn (Builder $query) => $query->where('bookings.agency_id', $filters->agencyId))
            ->when($filters->transportLineId !== null, fn (Builder $query) => $query->where('departures.transport_line_id', $filters->transportLineId))
            ->with([
                'booking.agency',
                'booking.departure.transportLine.originCity',
                'booking.departure.transportLine.destinationCity',
                'receivedBy',
            ])
            ->orderByDesc('payments.paid_at')
            ->orderByDesc('payments.id');
    }
}
