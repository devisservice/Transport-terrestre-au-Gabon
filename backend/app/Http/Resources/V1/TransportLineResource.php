<?php

namespace App\Http\Resources\V1;

use App\Models\TransportLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ligne origine → destination.
 *
 * @mixin TransportLine
 */
class TransportLineResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'origin' => CityResource::make($this->whenLoaded('originCity')),
            'destination' => CityResource::make($this->whenLoaded('destinationCity')),
            'distance_km' => $this->distance_km,
            'estimated_duration_minutes' => $this->estimated_duration_minutes,
            'base_price' => $this->base_price,
            'vip_price' => $this->vip_price,
        ];
    }
}
