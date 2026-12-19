<?php

namespace App\Http\Controllers\Api\V1\PublicSpace;

use App\Actions\Booking\CreateBooking;
use App\Actions\Documents\RenderTicketsPdf;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ShowPublicBookingRequest;
use App\Http\Requests\Api\V1\StoreBookingRequest;
use App\Http\Resources\V1\BookingResource;
use App\Models\Booking;
use App\Models\Departure;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Réservation en ligne par le voyageur : les sièges sont bloqués le temps du paiement.
 */
class PublicBookingController extends Controller
{
    public function store(StoreBookingRequest $request, CreateBooking $createBooking): JsonResponse
    {
        $departure = Departure::query()->findOrFail($request->integer('departure_id'));

        $booking = $createBooking->handle($departure, $request->customerData(), $request->passengers());

        return BookingResource::make($booking)->response()->setStatusCode(201);
    }

    /**
     * Consultation d'une réservation et de ses billets (référence + téléphone du voyageur).
     */
    public function show(ShowPublicBookingRequest $request, string $reference): BookingResource
    {
        $booking = $this->findBooking($reference, $request->normalizedPhone())
            ->load(['customer', 'tickets', 'payments', 'refund', 'departure.company', 'departure.transportLine.originCity', 'departure.transportLine.destinationCity']);

        return BookingResource::make($booking);
    }

    /**
     * Téléchargement des billets PDF (même contrôle : référence + téléphone).
     */
    public function tickets(ShowPublicBookingRequest $request, string $reference, RenderTicketsPdf $renderTickets): Response
    {
        return $renderTickets->handle($this->findBooking($reference, $request->normalizedPhone()));
    }

    private function findBooking(string $reference, string $phone): Booking
    {
        return Booking::query()
            ->where('reference', mb_strtoupper($reference))
            ->whereHas('customer', fn ($query) => $query->where('phone', $phone))
            ->firstOrFail();
    }
}
