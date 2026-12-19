<?php

namespace App\Models;

use App\Enums\VehicleClass;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\TransportLineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Ligne exploitée par une entreprise (origine → destination).
 */
#[Fillable(['company_id', 'origin_city_id', 'destination_city_id', 'distance_km', 'estimated_duration_minutes', 'base_price', 'vip_price', 'is_active'])]
class TransportLine extends Model
{
    /** @use HasFactory<TransportLineFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'distance_km' => 'integer',
            'estimated_duration_minutes' => 'integer',
            'base_price' => 'integer',
            'vip_price' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<City, $this>
     */
    public function originCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'origin_city_id');
    }

    /**
     * @return BelongsTo<City, $this>
     */
    public function destinationCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'destination_city_id');
    }

    /**
     * @return HasMany<Departure, $this>
     */
    public function departures(): HasMany
    {
        return $this->hasMany(Departure::class);
    }

    /**
     * Prix par défaut d'un départ selon la catégorie du véhicule.
     * Sans prix VIP défini, la ligne garde son prix de base.
     */
    public function priceFor(?VehicleClass $vehicleClass): int
    {
        return $vehicleClass === VehicleClass::Vip ? ($this->vip_price ?? $this->base_price) : $this->base_price;
    }

    /**
     * Libellé lisible « Origine → Destination » (charger originCity et destinationCity).
     */
    public function label(): string
    {
        return $this->originCity->name.' → '.$this->destinationCity->name;
    }
}
