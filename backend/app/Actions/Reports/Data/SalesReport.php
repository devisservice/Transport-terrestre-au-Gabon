<?php

namespace App\Actions\Reports\Data;

/**
 * Rapport des ventes d'une période. Montants en FCFA.
 *
 * - revenue / byPaymentMethod / byDay / byAgency / byLine : paiements encaissés (date d'encaissement) ;
 * - ticketsSold / byChannel : billets des réservations confirmées sur la période (hors annulés) ;
 * - bookingsCancelled : réservations annulées sur la période (hors expirations automatiques).
 */
final readonly class SalesReport
{
    /**
     * @param  list<BreakdownRow>  $byPaymentMethod
     * @param  list<BreakdownRow>  $byChannel
     * @param  list<BreakdownRow>  $byDay
     * @param  list<BreakdownRow>  $byAgency
     * @param  list<BreakdownRow>  $byLine
     * @param  list<BreakdownRow>  $byAgent
     * @param  int  $refundsPaid  Remboursements rendus sur la période
     */
    public function __construct(
        public ReportFilters $filters,
        public int $revenue,
        public int $paymentsCount,
        public int $ticketsSold,
        public int $bookingsCancelled,
        public array $byPaymentMethod,
        public array $byChannel,
        public array $byDay,
        public array $byAgency,
        public array $byLine,
        public array $byAgent,
        public int $refundsPaid,
    ) {}

    /**
     * Encaissements moins remboursements rendus sur la période.
     */
    public function netRevenue(): int
    {
        return $this->revenue - $this->refundsPaid;
    }

    /**
     * Prix moyen des billets vendus, hors billets annulés (0 si aucune vente).
     */
    public function averageTicketPrice(): int
    {
        return $this->ticketsSold === 0 ? 0 : (int) round(array_sum(array_map(fn (BreakdownRow $row): int => $row->amount, $this->byChannel)) / $this->ticketsSold);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $rows = fn (array $breakdown): array => array_map(fn (BreakdownRow $row): array => $row->toArray(), $breakdown);

        return [
            'filters' => $this->filters->toArray(),
            'currency' => 'XAF',
            'totals' => [
                'revenue' => $this->revenue,
                'refunds_paid' => $this->refundsPaid,
                'net_revenue' => $this->netRevenue(),
                'payments_count' => $this->paymentsCount,
                'tickets_sold' => $this->ticketsSold,
                'average_ticket_price' => $this->averageTicketPrice(),
                'bookings_cancelled' => $this->bookingsCancelled,
            ],
            'by_payment_method' => $rows($this->byPaymentMethod),
            'by_channel' => $rows($this->byChannel),
            'by_day' => $rows($this->byDay),
            'by_agency' => $rows($this->byAgency),
            'by_line' => $rows($this->byLine),
            'by_agent' => $rows($this->byAgent),
        ];
    }
}
