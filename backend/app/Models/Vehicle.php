<?php

namespace App\Models;

use App\Enums\VehicleClass;
use App\Enums\VehicleStatus;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Véhicule de la flotte d'une entreprise.
 */
#[Fillable(['company_id', 'registration_number', 'brand', 'model', 'seat_count', 'vehicle_class', 'status'])]
class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'seat_count' => 'integer',
            'vehicle_class' => VehicleClass::class,
            'status' => VehicleStatus::class,
        ];
    }
}
