<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Manifeste des passagers</title>
    @include('reports._styles')
</head>
<body>
    <h1>Manifeste des passagers</h1>
    <p class="meta"><strong>{{ $departure->company->name }}</strong>@if ($departure->company->tax_id) — NIF : {{ $departure->company->tax_id }}@endif</p>
    <p class="meta">{{ $departure->transportLine->label() }} — départ le {{ $departure->departs_at->format('d/m/Y à H:i') }}</p>
    <p class="meta">
        Véhicule : {{ $departure->vehicle?->registration_number ?? 'non affecté' }}
        @if ($departure->departureAgency) — {{ $departure->departureAgency->name }}@endif
    </p>
    <div class="footer">Généré le {{ now()->format('d/m/Y à H:i') }}</div>

    <h2>{{ $tickets->count() }} passager(s)</h2>
    @if ($tickets->isEmpty())
        <p class="empty">Aucun passager avec un billet payé.</p>
    @else
        <table class="data">
            <thead>
                <tr><th>Siège</th><th>Nom et prénom</th><th>Type</th><th>Pièce d'identité</th><th>Téléphone</th><th>Réservation</th><th>Embarqué</th></tr>
            </thead>
            <tbody>
                @foreach ($tickets as $ticket)
                    <tr>
                        <td>{{ $ticket->seat_number ?? '—' }}</td>
                        <td>{{ $ticket->passenger_last_name }} {{ $ticket->passenger_first_name }}</td>
                        <td>{{ $ticket->passenger_type->label() }}</td>
                        <td>{{ trim($ticket->passenger_id_type?->label().' '.$ticket->passenger_id_number) ?: '—' }}</td>
                        <td>{{ $ticket->passenger_phone ?? '—' }}</td>
                        <td>{{ $ticket->booking->reference }}</td>
                        <td>{{ $ticket->boarded_at ? 'Oui' : 'Non' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
