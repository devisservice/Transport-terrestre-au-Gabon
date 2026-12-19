<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Departure\CancelDeparture;
use App\Actions\Departure\ChangeDepartureStatus;
use App\Actions\Departure\CreateDeparture;
use App\Actions\Departure\UpdateDeparture;
use App\Actions\Documents\RenderManifestPdf;
use App\Enums\DepartureStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\SaveDepartureRequest;
use App\Http\Requests\Api\V1\Admin\UpdateDepartureStatusRequest;
use App\Http\Requests\Api\V1\ListDeparturesRequest;
use App\Http\Resources\V1\BookingResource;
use App\Http\Resources\V1\DepartureResource;
use App\Http\Resources\V1\TicketResource;
use App\Models\Departure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Départs de l'entreprise de l'utilisateur (isolation automatique par CompanyScope).
 */
class DepartureController extends Controller
{
    private const RELATIONS = ['transportLine.originCity', 'transportLine.destinationCity', 'vehicle', 'departureAgency'];

    public function index(ListDeparturesRequest $request): AnonymousResourceCollection
    {
        $departures = Departure::query()
            ->when($request->filled('date'), fn ($query) => $query->whereDate('departs_at', $request->string('date')->toString()))
            ->when($request->filled('transport_line_id'), fn ($query) => $query->where('transport_line_id', $request->integer('transport_line_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->with(self::RELATIONS)
            ->withCount('seatedTickets')
            ->orderBy('departs_at')
            ->orderBy('id')
            ->paginate($request->integer('per_page', 20));

        return DepartureResource::collection($departures);
    }

    /**
     * Détail d'un départ avec la liste des passagers (manifeste).
     */
    public function show(Departure $departure): JsonResponse
    {
        $passengers = $departure->activeTickets()
            ->with('booking')
            ->orderByRaw('seat_number IS NULL')
            ->orderBy('seat_number')
            ->get();

        return response()->json([
            'data' => [
                'departure' => $this->resource($departure),
                'passengers' => TicketResource::collection($passengers),
            ],
        ]);
    }

    public function store(SaveDepartureRequest $request, CreateDeparture $createDeparture): JsonResponse
    {
        /** @var array{transport_line_id: int, departs_at: string, vehicle_id?: int|null, departure_agency_id?: int|null, price?: int, seat_count?: int|null} $data */
        $data = $request->safe()->except('company_id');

        return $this->resource($createDeparture->handle($data))->response()->setStatusCode(201);
    }

    public function update(SaveDepartureRequest $request, Departure $departure, UpdateDeparture $updateDeparture): DepartureResource
    {
        /** @var array{vehicle_id?: int|null, departure_agency_id?: int|null, departs_at?: string, price?: int, seat_count?: int|null} $data */
        $data = $request->validated();

        return $this->resource($updateDeparture->handle($departure, $data));
    }

    public function updateStatus(UpdateDepartureStatusRequest $request, Departure $departure, ChangeDepartureStatus $changeStatus): DepartureResource
    {
        return $this->resource($changeStatus->handle($departure, DepartureStatus::from($request->string('status')->toString())));
    }

    /**
     * Annule le départ et renvoie les réservations annulées (voyageurs à prévenir).
     */
    public function cancel(Departure $departure, CancelDeparture $cancelDeparture): JsonResponse
    {
        $cancelledBookings = $cancelDeparture->handle($departure);

        return response()->json([
            'data' => [
                'departure' => $this->resource($departure->refresh()),
                'cancelled_bookings_count' => $cancelledBookings->count(),
                'cancelled_bookings' => BookingResource::collection($cancelledBookings),
            ],
        ]);
    }

    public function manifest(Departure $departure, RenderManifestPdf $renderManifest): Response
    {
        return $renderManifest->handle($departure);
    }

    private function resource(Departure $departure): DepartureResource
    {
        return DepartureResource::make($departure->load(self::RELATIONS)->loadCount('seatedTickets'));
    }
}
