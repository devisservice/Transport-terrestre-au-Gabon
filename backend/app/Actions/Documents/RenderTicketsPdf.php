<?php

namespace App\Actions\Documents;

use App\Enums\BookingStatus;
use App\Enums\TicketStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Ticket;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Billets PDF d'une réservation payée : une page par passager, avec QR code,
 * identité légale du transporteur (nom, NIF, RCCM) et conditions de vente.
 */
class RenderTicketsPdf
{
    private const QR_SIZE_PIXELS = 400;

    public function handle(Booking $booking): Response
    {
        if ($booking->status !== BookingStatus::Confirmed) {
            throw BookingException::ticketsNotIssued();
        }

        $booking->load(['company', 'departure.transportLine.originCity', 'departure.transportLine.destinationCity', 'departure.departureAgency', 'departure.vehicle', 'tickets']);

        $tickets = $booking->tickets->where('status', '!=', TicketStatus::Cancelled)->values();
        $writer = new Writer(new GDLibRenderer(self::QR_SIZE_PIXELS, 1));

        return Pdf::loadView('documents.tickets', [
            'booking' => $booking,
            'company' => $booking->company,
            'departure' => $booking->departure,
            'tickets' => $tickets,
            'qrCodes' => $tickets->mapWithKeys(fn (Ticket $ticket): array => [
                $ticket->id => 'data:image/png;base64,'.base64_encode($writer->writeString($ticket->code)),
            ]),
            'logo' => $this->logo($booking->company),
            'cancellationHours' => (int) config('booking.cancellation_deadline_hours'),
            'cancellationFee' => (int) config('booking.cancellation_fee_percent'),
        ])->setPaper('a5')->download("billet-{$booking->reference}.pdf");
    }

    /**
     * Logo intégré au PDF. Un fichier absent ne doit jamais empêcher d'émettre le billet.
     */
    private function logo(Company $company): ?string
    {
        $disk = Storage::disk('public');

        if ($company->logo_path === null || ! $disk->exists($company->logo_path)) {
            return null;
        }

        return 'data:'.$disk->mimeType($company->logo_path).';base64,'.base64_encode((string) $disk->get($company->logo_path));
    }
}
