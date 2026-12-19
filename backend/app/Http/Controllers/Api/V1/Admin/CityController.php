<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\StoreCityRequest;
use App\Http\Resources\V1\CityResource;
use App\Models\City;
use Illuminate\Http\JsonResponse;

/**
 * Référentiel des villes, géré par l'administrateur plateforme.
 * La liste est publique : GET /api/v1/public/cities.
 */
class CityController extends Controller
{
    public function store(StoreCityRequest $request): JsonResponse
    {
        return CityResource::make(City::create($request->validated()))->response()->setStatusCode(201);
    }
}
