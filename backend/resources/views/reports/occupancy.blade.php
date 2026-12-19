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
            <td><div class="value">{{ number_format($report->totals->rate(), 1, ',', ' ') }} %</div><div class="label">Taux de remplissage</div></td>
            <td><div class="value">{{ number_format($report->totals->departures, 0, ',', ' ') }}</div><div class="label">Départs</div></td>
            <td><div class="value">{{ number_format($report->totals->seatsOffered, 0, ',', ' ') }}</div><div class="label">Places offertes</div></td>
            <td><div class="value">{{ number_format($report->totals->seatsSold, 0, ',', ' ') }}</div><div class="label">Places vendues</div></td>
        </tr>
    </table>

    @foreach (['Par ligne' => $report->byLine, 'Par départ' => $report->departures] as $title => $rows)
        <h2>{{ $title }}</h2>
        @if ($rows === [])
            <p class="empty">Aucun départ sur la période.</p>
        @else
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $title === 'Par ligne' ? 'Ligne' : 'Départ' }}</th>
                        @if ($title === 'Par ligne')
                            <th class="num">Départs</th>
                        @endif
                        <th class="num">Places offertes</th>
                        <th class="num">Places vendues</th>
                        <th class="num">Taux</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>{{ $row->label }}</td>
                            @if ($title === 'Par ligne')
                                <td class="num">{{ $row->departures }}</td>
                            @endif
                            <td class="num">{{ $row->seatsOffered }}</td>
                            <td class="num">{{ $row->seatsSold }}</td>
                            <td class="num">{{ number_format($row->rate(), 1, ',', ' ') }} %</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach
</body>
</html>
