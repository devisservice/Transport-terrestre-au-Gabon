<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Models\Departure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * Création (POST) et modification (PATCH) d'un départ.
 * La ligne ne peut pas être changée après création : annuler puis recréer le départ.
 */
class SaveDepartureRequest extends CompanyScopedRequest
{
    protected function routeResource(): ?Model
    {
        $departure = $this->route('departure');

        return $departure instanceof Departure ? $departure : null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->companyRules(),
            'transport_line_id' => $this->isCreation()
                ? ['required', 'integer', $this->existsInCompany('transport_lines')]
                : ['prohibited'],
            'vehicle_id' => ['nullable', 'integer', $this->existsInCompany('vehicles')],
            'departure_agency_id' => ['nullable', 'integer', $this->existsInCompany('agencies')],
            'departs_at' => [...$this->requiredOnCreate(), 'date', 'after:now'],
            'price' => ['sometimes', 'integer', 'min:100', 'max:1000000'],
            'seat_count' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'transport_line_id.prohibited' => 'La ligne d\'un départ ne peut pas être modifiée : annulez-le et créez-en un nouveau.',
            'departs_at.after' => 'La date de départ doit être dans le futur.',
        ];
    }
}
