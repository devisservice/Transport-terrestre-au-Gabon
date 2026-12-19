<?php

namespace App\Http\Controllers\Api\V1\PublicSpace;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\CityResource;
use App\Models\City;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CityController extends Controller
{
    /**
     * Villes desservies, pour les listes de choix origine / destination.
     */
    public function index(): AnonymousResourceCollection
    {
        return CityResource::collection(City::query()->orderBy('name')->get());
    }
}
