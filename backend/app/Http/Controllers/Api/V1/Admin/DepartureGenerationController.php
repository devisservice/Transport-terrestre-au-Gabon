<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Departure\GenerateDepartures;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\GenerateDeparturesRequest;
use Illuminate\Http\JsonResponse;

/**
 * Création des départs d'une grille horaire sur une période.
 */
class DepartureGenerationController extends Controller
{
    public function store(GenerateDeparturesRequest $request, GenerateDepartures $generateDepartures): JsonResponse
    {
        /** @var array{transport_line_id: int, start_date: string, end_date: string, days_of_week: list<int>, times: list<string>, vehicle_id?: int|null, departure_agency_id?: int|null, price?: int, seat_count?: int|null} $data */
        $data = $request->safe()->except('company_id');

        $result = $generateDepartures->handle($data);

        return response()->json([
            'data' => $result,
            'message' => "{$result['created']} départ(s) créé(s), {$result['skipped']} créneau(x) déjà existant(s) ignoré(s).",
        ], 201);
    }
}
