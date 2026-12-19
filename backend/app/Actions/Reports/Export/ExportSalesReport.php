<?php

namespace App\Actions\Reports\Export;

use App\Actions\Reports\Data\BreakdownRow;
use App\Actions\Reports\Data\ReportHeader;
use App\Actions\Reports\Data\SalesReport;
use App\Actions\Reports\PaymentJournalQuery;
use App\Models\Payment;
use Symfony\Component\HttpFoundation\Response;

/**
 * Export du rapport des ventes.
 * PDF : synthèse et ventilations. Excel : idem + journal complet des paiements.
 */
class ExportSalesReport
{
    public function __construct(
        private ReportFileResponse $files,
        private PaymentJournalQuery $journal,
    ) {}

    public function handle(SalesReport $report, ReportHeader $header, string $format): Response
    {
        $fileName = 'rapport-ventes-'.$report->filters->fileSuffix().'.'.$format;

        if ($format === 'pdf') {
            return $this->files->pdf('reports.sales', ['report' => $report, 'header' => $header], $fileName);
        }

        return $this->files->xlsx(function (XlsxWorkbook $workbook) use ($report, $header): void {
            $workbook->summarySheet($header, [
                'Chiffre d\'affaires encaissé (FCFA)' => $report->revenue,
                'Remboursements rendus (FCFA)' => $report->refundsPaid,
                'Chiffre d\'affaires net (FCFA)' => $report->netRevenue(),
                'Nombre de paiements' => $report->paymentsCount,
                'Billets vendus' => $report->ticketsSold,
                'Prix moyen par billet (FCFA)' => $report->averageTicketPrice(),
                'Réservations annulées' => $report->bookingsCancelled,
            ]);

            $this->breakdownSheet($workbook, 'Par jour', 'Jour', 'Paiements', $report->byDay);
            $this->breakdownSheet($workbook, 'Par agence', 'Agence', 'Paiements', $report->byAgency);
            $this->breakdownSheet($workbook, 'Par ligne', 'Ligne', 'Paiements', $report->byLine);
            $this->breakdownSheet($workbook, 'Par agent', 'Agent', 'Paiements', $report->byAgent);
            $this->breakdownSheet($workbook, 'Par moyen de paiement', 'Moyen', 'Paiements', $report->byPaymentMethod);
            $this->breakdownSheet($workbook, 'Par canal', 'Canal', 'Billets', $report->byChannel);

            $workbook->sheet(
                'Journal des paiements',
                ['Date', 'Référence', 'Canal', 'Agence', 'Ligne', 'Départ', 'Moyen', 'Statut', 'Montant (FCFA)', 'Encaissé par'],
                $this->journal->handle($report->filters)->lazy(500)->map(fn (Payment $payment): array => [
                    $payment->paid_at?->format('d/m/Y H:i'),
                    $payment->booking->reference,
                    $payment->booking->channel->label(),
                    $payment->booking->agency?->name ?? 'En ligne',
                    $payment->booking->departure->transportLine->label(),
                    $payment->booking->departure->departs_at->format('d/m/Y H:i'),
                    $payment->method->label(),
                    $payment->status->label(),
                    $payment->amount,
                    $payment->receivedBy?->name,
                ]),
            );
        }, $fileName);
    }

    /**
     * @param  list<BreakdownRow>  $rows
     */
    private function breakdownSheet(XlsxWorkbook $workbook, string $name, string $keyHeader, string $countHeader, array $rows): void
    {
        $workbook->sheet($name, [$keyHeader, $countHeader, 'Montant (FCFA)'], array_map(
            fn (BreakdownRow $row): array => [$row->label, $row->count, $row->amount],
            $rows,
        ));
    }
}
