<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Booking\CancelBooking;
use App\Actions\Booking\CreateBooking;
use App\Actions\Documents\RenderTicketsPdf;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreBookingRequest;
use App\Http\Resources\V1\BookingResource;
use App\Models\Booking;
use App\Models\Departure;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ventes au guichet : réservation confirmée immédiatement et encaissée en espèces.
 */
class BookingController extends Controller
{
    public function store(StoreBookingRequest $request, CreateBooking $createBooking): JsonResponse
    {
        /** @var User $seller */
        $seller = $request->user();

        // Le scope multi-entreprise renvoie 404 si le départ appartient à une autre entreprise.
        $departure = Departure::query()->findOrFail($request->integer('departure_id'));

        $booking = $createBooking->handle($departure, $request->customerData(), $request->passengers(), $seller);

        return BookingResource::make($booking->load('payments'))->response()->setStatusCode(201);
    }

    public function show(Booking $booking): BookingResource
    {
        return BookingResource::make($booking->load([
            'customer', 'tickets', 'payments', 'refund', 'departure.transportLine.originCity', 'departure.transportLine.destinationCity',
        ]));
    }

    /**
     * Billets PDF à imprimer au guichet.
     */
    public function tickets(Booking $booking, RenderTicketsPdf $renderTickets): Response
    {
        return $renderTickets->handle($booking);
    }

    public function cancel(Request $request, Booking $booking, CancelBooking $cancelBooking): BookingResource
    {
        return BookingResource::make($cancelBooking->handle($booking));
    }
}
