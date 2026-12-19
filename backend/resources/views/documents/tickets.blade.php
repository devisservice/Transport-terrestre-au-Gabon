<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Billet {{ $booking->reference }}</title>
    <style>
        @page { margin: 24px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9px; color: #1f2937; margin: 0; }
        .page-break { page-break-after: always; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; }
        .company { font-size: 14px; font-weight: bold; color: #0f4c81; }
        .muted { color: #475569; }
        .logo { max-height: 46px; max-width: 120px; }
        .route { background: #0f4c81; color: #ffffff; padding: 10px 12px; margin: 12px 0; font-size: 14px; font-weight: bold; }
        .label { color: #475569; font-size: 8px; }
        .value { font-size: 12px; font-weight: bold; padding-bottom: 9px; }
        .qr { width: 150px; height: 150px; }
        .terms { border-top: 1px solid #cbd5e1; margin-top: 12px; padding-top: 8px; color: #475569; font-size: 8px; }
        .terms p { margin: 0 0 3px; }
    </style>
</head>
<body>
@foreach ($tickets as $ticket)
    <div @class(['page-break' => ! $loop->last])>
        <table>
            <tr>
                <td>
                    <div class="company">{{ $company->name }}</div>
                    @if ($company->tax_id)<div class="muted">NIF : {{ $company->tax_id }}</div>@endif
                    @if ($company->rccm)<div class="muted">RCCM : {{ $company->rccm }}</div>@endif
                    @if ($company->phone)<div class="muted">Tél. : {{ $company->phone }}</div>@endif
                </td>
                <td style="text-align: right">@if ($logo)<img class="logo" src="{{ $logo }}" alt="">@endif</td>
            </tr>
        </table>

        <div class="route">{{ $departure->transportLine->label() }}</div>

        <table>
            <tr>
                <td style="width: 58%">
                    <div class="label">Passager</div>
                    <div class="value">{{ $ticket->passenger_first_name }} {{ $ticket->passenger_last_name }} ({{ $ticket->passenger_type->label() }})</div>
                    <div class="label">Départ</div>
                    <div class="value">{{ $departure->departs_at->format('d/m/Y à H:i') }}</div>
                    <div class="label">Siège</div>
                    <div class="value">{{ $ticket->seat_number ?? 'Sans siège' }}</div>
                    @if ($departure->departureAgency)
                        <div class="label">Lieu de départ</div>
                        <div class="value">{{ $departure->departureAgency->name }}</div>
                    @endif
                    <div class="label">Prix</div>
                    <div class="value">{{ $ticket->price === 0 ? 'Gratuit' : number_format($ticket->price, 0, ',', ' ').' FCFA' }}</div>
                </td>
                <td style="text-align: center">
                    <img class="qr" src="{{ $qrCodes[$ticket->id] }}" alt="Code QR du billet">
                    <div class="label">Réservation</div>
                    <div class="value">{{ $booking->reference }}</div>
                </td>
            </tr>
        </table>

        <div class="terms">
            <p>Présentez ce billet et votre pièce d'identité (CNI ou passeport) à l'embarquement.</p>
            <p>Annulation possible jusqu'à {{ $cancellationHours }} h avant le départ, avec {{ $cancellationFee }} % de frais.</p>
            @if ($company->ticket_terms)<p>{!! nl2br(e($company->ticket_terms)) !!}</p>@endif
        </div>
    </div>
@endforeach
</body>
</html>
