<?php

namespace App\Actions\Documents;

use App\Enums\TicketStatus;
use App\Models\Departure;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * Manifeste PDF d'un départ : passagers dont le billet est payé, classés par siège
 * (bébés sans siège en fin de liste).
 */
class RenderManifestPdf
{
    public function handle(Departure $departure): Response
    {
        $departure->load(['company', 'transportLine.originCity', 'transportLine.destinationCity', 'vehicle', 'departureAgency']);

        $tickets = $departure->tickets()
            ->whereIn('status', [TicketStatus::Valid, TicketStatus::Boarded])
            ->with('booking')
            ->orderByRaw('seat_number IS NULL')
            ->orderBy('seat_number')
            ->orderBy('id')
            ->get();

        return Pdf::loadView('documents.manifest', ['departure' => $departure, 'tickets' => $tickets])
            ->setPaper('a4')
            ->download("manifeste-{$departure->id}-{$departure->departs_at->format('Y-m-d-Hi')}.pdf");
    }
}
