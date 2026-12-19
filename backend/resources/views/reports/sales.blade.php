<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $header->title }}</title>
    @include('reports._styles')
</head>
<body>
    @include('reports._header')

    <table class="kpis">
        <tr>
            <td><div class="value">{{ number_format($report->revenue, 0, ',', ' ') }} FCFA</div><div class="label">Chiffre d'affaires encaissé<br>Net de remboursements :<br><span class="nowrap">{{ number_format($report->netRevenue(), 0, ',', ' ') }} FCFA</span></div></td>
            <td><div class="value">{{ number_format($report->ticketsSold, 0, ',', ' ') }}</div><div class="label">Billets vendus</div></td>
            <td><div class="value">{{ number_format($report->averageTicketPrice(), 0, ',', ' ') }} FCFA</div><div class="label">Prix moyen par billet</div></td>
            <td><div class="value">{{ number_format($report->bookingsCancelled, 0, ',', ' ') }}</div><div class="label">Réservations annulées</div></td>
        </tr>
    </table>

    @include('reports._breakdown', ['title' => 'Par agence', 'keyHeader' => 'Agence', 'countHeader' => 'Paiements', 'rows' => $report->byAgency])
    @include('reports._breakdown', ['title' => 'Par ligne', 'keyHeader' => 'Ligne', 'countHeader' => 'Paiements', 'rows' => $report->byLine])
    @include('reports._breakdown', ['title' => 'Par agent', 'keyHeader' => 'Agent', 'countHeader' => 'Paiements', 'rows' => $report->byAgent])
    @include('reports._breakdown', ['title' => 'Par moyen de paiement', 'keyHeader' => 'Moyen', 'countHeader' => 'Paiements', 'rows' => $report->byPaymentMethod])
    @include('reports._breakdown', ['title' => 'Par canal de vente', 'keyHeader' => 'Canal', 'countHeader' => 'Billets', 'rows' => $report->byChannel])
    @include('reports._breakdown', ['title' => 'Par jour', 'keyHeader' => 'Jour', 'countHeader' => 'Paiements', 'rows' => $report->byDay])
</body>
</html>
