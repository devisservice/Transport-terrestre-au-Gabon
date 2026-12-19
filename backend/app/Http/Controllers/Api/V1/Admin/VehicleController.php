<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\VehicleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\SaveVehicleRequest;
use App\Http\Resources\V1\VehicleResource;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Flotte de l'entreprise. Un véhicule n'est jamais supprimé : on le passe hors service.
 */
class VehicleController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['status' => ['nullable', Rule::enum(VehicleStatus::class)]]);

        $vehicles = Vehicle::query()
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->orderBy('registration_number')
            ->orderBy('id')
            ->get();

        return VehicleResource::collection($vehicles);
    }

    public function store(SaveVehicleRequest $request): JsonResponse
    {
        $vehicle = Vehicle::create([
            'status' => VehicleStatus::Active,
            ...$request->safe()->except('company_id'),
            'company_id' => $request->targetCompanyId(),
        ]);

        return VehicleResource::make($vehicle)->response()->setStatusCode(201);
    }

    public function show(Vehicle $vehicle): VehicleResource
    {
        return VehicleResource::make($vehicle);
    }

    /**
     * Changer le nombre de places n'affecte pas les départs déjà programmés
     * (leur capacité est figée) : réaffecter le véhicule à un départ pour l'appliquer.
     */
    public function update(SaveVehicleRequest $request, Vehicle $vehicle): VehicleResource
    {
        $vehicle->update($request->validated());

        return VehicleResource::make($vehicle);
    }
}
