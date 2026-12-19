<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Models\TransportLine;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * Création (POST) et modification (PATCH) d'une ligne.
 * Une entreprise ne peut exploiter qu'une ligne par couple origine → destination.
 */
class SaveTransportLineRequest extends CompanyScopedRequest
{
    protected function routeResource(): ?Model
    {
        $line = $this->route('transportLine');

        return $line instanceof TransportLine ? $line : null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var TransportLine|null $line */
        $line = $this->routeResource();
        $originCityId = $this->filled('origin_city_id') ? $this->integer('origin_city_id') : $line?->origin_city_id;
        $destinationCityId = $this->filled('destination_city_id') ? $this->integer('destination_city_id') : $line?->destination_city_id;

        return [
            ...$this->companyRules(),
            'origin_city_id' => [...$this->requiredOnCreate(), 'integer', 'exists:cities,id'],
            'destination_city_id' => [
                ...$this->requiredOnCreate(), 'integer', 'exists:cities,id',
                function (string $attribute, mixed $value, \Closure $fail) use ($originCityId, $destinationCityId): void {
                    if ($originCityId !== null && $originCityId === $destinationCityId) {
                        $fail('La ville d\'arrivée doit être différente de la ville de départ.');
                    }
                },
                $this->uniqueInCompany('transport_lines', 'destination_city_id')->where('origin_city_id', $originCityId),
            ],
            'distance_km' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'estimated_duration_minutes' => [...$this->requiredOnCreate(), 'integer', 'min:10', 'max:2880'],
            'base_price' => [...$this->requiredOnCreate(), 'integer', 'min:100', 'max:1000000'],
            'vip_price' => ['nullable', 'integer', 'min:100', 'max:1000000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'destination_city_id.unique' => 'Votre entreprise exploite déjà cette ligne.',
        ];
    }
}
