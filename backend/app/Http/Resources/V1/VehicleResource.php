<?php

namespace App\Http\Resources\V1;

use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Véhicule (informations utiles aux voyageurs et au personnel).
 *
 * @mixin Vehicle
 */
class VehicleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'registration_number' => $this->registration_number,
            'brand' => $this->brand,
            'model' => $this->model,
            'seat_count' => $this->seat_count,
            'vehicle_class' => $this->vehicle_class->value,
            'vehicle_class_label' => $this->vehicle_class->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
        ];
    }
}
