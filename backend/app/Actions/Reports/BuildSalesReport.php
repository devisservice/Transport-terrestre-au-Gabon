<?php

namespace App\Actions\Reports;

use App\Actions\Reports\Data\BreakdownRow;
use App\Actions\Reports\Data\ReportFilters;
use App\Actions\Reports\Data\SalesReport;
use App\Enums\BookingChannel;
use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Enums\TicketStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Calcule le rapport des ventes par agrégats SQL (aucun chargement ligne à ligne).
 * Le scope multi-entreprise s'applique à chaque requête via les modèles Eloquent.
 */
class BuildSalesReport
{
    public function __construct(private ReportLabels $labels) {}

    public function handle(ReportFilters $filters): SalesReport
    {
        $totals = $this->payments($filters)
            ->toBase()
            ->selectRaw('COUNT(*) as payments_count, COALESCE(SUM(payments.amount), 0) as revenue')
            ->first();

        $byMethod = $this->groupedPayments($filters, 'payments.method')
            ->map(fn (object $row): BreakdownRow => new BreakdownRow(
                (string) $row->grp,
                PaymentMethod::tryFrom((string) $row->grp)?->label() ?? (string) $row->grp,
                (int) $row->cnt,
                (int) $row->total,
            ))->all();

        $byDay = $this->groupedPayments($filters, 'DATE(payments.paid_at)', raw: true)
            ->map(fn (object $row): BreakdownRow => new BreakdownRow(
                (string) $row->grp,
                CarbonImmutable::parse((string) $row->grp)->format('d/m/Y'),
                (int) $row->cnt,
                (int) $row->total,
            ))->all();

        $agencyRows = $this->groupedPayments($filters, 'bookings.agency_id');
        $agencyNames = $this->labels->agencies($this->ids($agencyRows));
        $byAgency = $agencyRows
            ->map(fn (object $row): BreakdownRow => new BreakdownRow(
                $row->grp === null ? 'online' : (string) $row->grp,
                $row->grp === null ? ReportLabels::ONLINE_SALES : ($agencyNames[(int) $row->grp] ?? ReportLabels::NO_AGENCY),
                (int) $row->cnt,
                (int) $row->total,
            ))->all();

        $lineRows = $this->groupedPayments($filters, 'departures.transport_line_id');
        $lineNames = $this->labels->lines($this->ids($lineRows));
        $byLine = $lineRows
            ->map(fn (object $row): BreakdownRow => new BreakdownRow(
                (string) $row->grp,
                $lineNames[(int) $row->grp] ?? (string) $row->grp,
                (int) $row->cnt,
                (int) $row->total,
            ))->all();

        $agentRows = $this->groupedPayments($filters, 'payments.received_by_user_id');
        $agentNames = $this->labels->users($this->ids($agentRows));
        $byAgent = $agentRows
            ->map(fn (object $row): BreakdownRow => new BreakdownRow(
                $row->grp === null ? 'online' : (string) $row->grp,
                $row->grp === null ? ReportLabels::ONLINE_SALES : ($agentNames[(int) $row->grp] ?? (string) $row->grp),
                (int) $row->cnt,
                (int) $row->total,
            ))->all();

        $byChannel = $this->soldTickets($filters)
            ->toBase()
            ->selectRaw('bookings.channel as grp, COUNT(*) as cnt, COALESCE(SUM(tickets.price), 0) as total')
            ->groupBy('bookings.channel')
            ->orderBy('bookings.channel')
            ->get()
            ->map(fn (object $row): BreakdownRow => new BreakdownRow(
                (string) $row->grp,
                BookingChannel::tryFrom((string) $row->grp)?->label() ?? (string) $row->grp,
                (int) $row->cnt,
                (int) $row->total,
            ))->all();

        return new SalesReport(
            filters: $filters,
            revenue: (int) ($totals->revenue ?? 0),
            paymentsCount: (int) ($totals->payments_count ?? 0),
            ticketsSold: array_sum(array_map(fn (BreakdownRow $row): int => $row->count, $byChannel)),
            bookingsCancelled: $this->cancelledBookings($filters),
            byPaymentMethod: array_values($byMethod),
            byChannel: array_values($byChannel),
            byDay: array_values($byDay),
            byAgency: array_values($byAgency),
            byLine: array_values($byLine),
            byAgent: array_values($byAgent),
            refundsPaid: $this->refundsPaid($filters),
        );
    }

    /**
     * Paiements encaissés sur la période, avec leur réservation et leur départ.
     *
     * @return Builder<Payment>
     */
    private function payments(ReportFilters $filters): Builder
    {
        return Payment::query()
            ->join('bookings', 'bookings.id', '=', 'payments.booking_id')
            ->join('departures', 'departures.id', '=', 'bookings.departure_id')
            ->where('payments.status', PaymentStatus::Succeeded->value)
            ->whereBetween('payments.paid_at', [$filters->from, $filters->to])
            ->when($filters->companyId !== null, fn (Builder $query) => $query->where('payments.company_id', $filters->companyId))
            ->when($filters->agencyId !== null, fn (Builder $query) => $query->where('bookings.agency_id', $filters->agencyId))
            ->when($filters->transportLineId !== null, fn (Builder $query) => $query->where('departures.transport_line_id', $filters->transportLineId));
    }

    /**
     * @return Collection<int, object{grp: mixed, cnt: int|string, total: int|string}>
     */
    private function groupedPayments(ReportFilters $filters, string $expression, bool $raw = false): Collection
    {
        $query = $this->payments($filters)
            ->toBase()
            ->selectRaw("{$expression} as grp, COUNT(*) as cnt, COALESCE(SUM(payments.amount), 0) as total");

        $raw ? $query->groupByRaw($expression)->orderByRaw($expression) : $query->groupBy($expression)->orderBy($expression);

        return $query->get();
    }

    /**
     * Billets valides ou embarqués des réservations confirmées sur la période.
     *
     * @return Builder<Ticket>
     */
    private function soldTickets(ReportFilters $filters): Builder
    {
        return Ticket::query()
            ->join('bookings', 'bookings.id', '=', 'tickets.booking_id')
            ->join('departures', 'departures.id', '=', 'tickets.departure_id')
            ->whereIn('tickets.status', [TicketStatus::Valid->value, TicketStatus::Boarded->value])
            ->whereBetween('bookings.confirmed_at', [$filters->from, $filters->to])
            ->when($filters->companyId !== null, fn (Builder $query) => $query->where('tickets.company_id', $filters->companyId))
            ->when($filters->agencyId !== null, fn (Builder $query) => $query->where('bookings.agency_id', $filters->agencyId))
            ->when($filters->transportLineId !== null, fn (Builder $query) => $query->where('departures.transport_line_id', $filters->transportLineId));
    }

    private function refundsPaid(ReportFilters $filters): int
    {
        return (int) Refund::query()
            ->join('bookings', 'bookings.id', '=', 'refunds.booking_id')
            ->join('departures', 'departures.id', '=', 'bookings.departure_id')
            ->where('refunds.status', RefundStatus::Paid->value)
            ->whereBetween('refunds.paid_at', [$filters->from, $filters->to])
            ->when($filters->companyId !== null, fn (Builder $query) => $query->where('refunds.company_id', $filters->companyId))
            ->when($filters->agencyId !== null, fn (Builder $query) => $query->where('bookings.agency_id', $filters->agencyId))
            ->when($filters->transportLineId !== null, fn (Builder $query) => $query->where('departures.transport_line_id', $filters->transportLineId))
            ->sum('refunds.amount');
    }

    private function cancelledBookings(ReportFilters $filters): int
    {
        return Booking::query()
            ->join('departures', 'departures.id', '=', 'bookings.departure_id')
            ->where('bookings.status', BookingStatus::Cancelled->value)
            ->whereBetween('bookings.cancelled_at', [$filters->from, $filters->to])
            ->when($filters->companyId !== null, fn (Builder $query) => $query->where('bookings.company_id', $filters->companyId))
            ->when($filters->agencyId !== null, fn (Builder $query) => $query->where('bookings.agency_id', $filters->agencyId))
            ->when($filters->transportLineId !== null, fn (Builder $query) => $query->where('departures.transport_line_id', $filters->transportLineId))
            ->count();
    }

    /**
     * @param  Collection<int, object{grp: mixed}>  $rows
     * @return list<int>
     */
    private function ids(Collection $rows): array
    {
        return $rows->pluck('grp')->filter(fn (mixed $id): bool => $id !== null)->map(fn (mixed $id): int => (int) $id)->values()->all();
    }
}
