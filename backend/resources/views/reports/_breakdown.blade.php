{{-- Tableau de ventilation : $title, $keyHeader, $countHeader, $rows (list<BreakdownRow>) --}}
<h2>{{ $title }}</h2>
@if ($rows === [])
    <p class="empty">Aucune donnée sur la période.</p>
@else
    <table class="data">
        <thead>
            <tr>
                <th>{{ $keyHeader }}</th>
                <th class="num">{{ $countHeader }}</th>
                <th class="num">Montant (FCFA)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row->label }}</td>
                    <td class="num">{{ number_format($row->count, 0, ',', ' ') }}</td>
                    <td class="num">{{ number_format($row->amount, 0, ',', ' ') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
