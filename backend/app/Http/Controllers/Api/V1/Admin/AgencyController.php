<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\SaveAgencyRequest;
use App\Http\Resources\V1\AgencyResource;
use App\Models\Agency;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Agences de l'entreprise. Une agence n'est jamais supprimée (historique des ventes) : on la désactive.
 */
class AgencyController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $agencies = Agency::query()
            ->when($request->has('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->with('city')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return AgencyResource::collection($agencies);
    }

    public function store(SaveAgencyRequest $request): JsonResponse
    {
        $agency = Agency::create([
            ...$request->safe()->except('company_id'),
            'company_id' => $request->targetCompanyId(),
        ]);

        return AgencyResource::make($agency->load('city'))->response()->setStatusCode(201);
    }

    public function show(Agency $agency): AgencyResource
    {
        return AgencyResource::make($agency->load('city'));
    }

    public function update(SaveAgencyRequest $request, Agency $agency): AgencyResource
    {
        $agency->update($request->validated());

        return AgencyResource::make($agency->load('city'));
    }
}
