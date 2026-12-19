<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\SaveTransportLineRequest;
use App\Http\Resources\V1\TransportLineResource;
use App\Models\TransportLine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Lignes exploitées par l'entreprise. Une ligne n'est jamais supprimée : on la désactive.
 */
class TransportLineController extends Controller
{
    private const RELATIONS = ['originCity', 'destinationCity'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $lines = TransportLine::query()
            ->when($request->has('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->with(self::RELATIONS)
            ->orderBy('origin_city_id')
            ->orderBy('destination_city_id')
            ->orderBy('id')
            ->get();

        return TransportLineResource::collection($lines);
    }

    public function store(SaveTransportLineRequest $request): JsonResponse
    {
        $line = TransportLine::create([
            ...$request->safe()->except('company_id'),
            'company_id' => $request->targetCompanyId(),
        ]);

        return TransportLineResource::make($line->load(self::RELATIONS))->response()->setStatusCode(201);
    }

    public function show(TransportLine $transportLine): TransportLineResource
    {
        return TransportLineResource::make($transportLine->load(self::RELATIONS));
    }

    /**
     * Le nouveau prix de base ne s'applique qu'aux départs créés ensuite :
     * le prix des départs existants reste celui affiché aux voyageurs.
     */
    public function update(SaveTransportLineRequest $request, TransportLine $transportLine): TransportLineResource
    {
        $transportLine->update($request->validated());

        return TransportLineResource::make($transportLine->load(self::RELATIONS));
    }
}
