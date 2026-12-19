<?php

namespace App\Http\Controllers\Api\V1\PublicSpace;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SearchDeparturesRequest;
use App\Http\Resources\V1\DepartureResource;
use App\Http\Resources\V1\SeatMapResource;
use App\Models\Departure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Recherche de trajets côté voyageur, tous transporteurs actifs confondus.
 */
class DepartureSearchController extends Controller
{
    public function index(SearchDeparturesRequest $request): AnonymousResourceCollection
    {
        $departures = Departure::query()
            ->openForSale()
            ->whereDate('departs_at', $request->string('date')->toString())
            ->whereHas('transportLine', fn (Builder $query): Builder => $query
                ->where('origin_city_id', $request->integer('origin_city_id'))
                ->where('destination_city_id', $request->integer('destination_city_id'))
                ->where('is_active', true))
            ->whereHas('company', fn (Builder $query): Builder => $query->where('is_active', true))
            ->with(['company', 'transportLine.originCity', 'transportLine.destinationCity', 'vehicle', 'departureAgency.city'])
            ->withCount('seatedTickets')
            ->orderBy('departs_at')
            ->orderBy('id')
            ->get();

        return DepartureResource::collection($departures);
    }

    public function seats(Departure $departure): SeatMapResource
    {
        return SeatMapResource::make($departure->load(['seatedTickets' => fn ($query) => $query->select(['id', 'departure_id', 'seat_number'])]));
    }
}
