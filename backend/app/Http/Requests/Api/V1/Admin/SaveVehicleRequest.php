<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\VehicleClass;
use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Création (POST) et modification (PATCH) d'un véhicule.
 */
class SaveVehicleRequest extends CompanyScopedRequest
{
    protected function routeResource(): ?Model
    {
        $vehicle = $this->route('vehicle');

        return $vehicle instanceof Vehicle ? $vehicle : null;
    }

    /**
     * L'immatriculation est stockée en majuscules, sans espaces superflus.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('registration_number')) {
            $this->merge([
                'registration_number' => mb_strtoupper(trim(preg_replace('/\s+/', ' ', $this->string('registration_number')->toString()) ?? '')),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->companyRules(),
            'registration_number' => [...$this->requiredOnCreate(), 'string', 'max:20', $this->uniqueInCompany('vehicles', 'registration_number')],
            'brand' => ['nullable', 'string', 'max:60'],
            'model' => ['nullable', 'string', 'max:60'],
            'seat_count' => [...$this->requiredOnCreate(), 'integer', 'min:1', 'max:100'],
            'vehicle_class' => [...$this->requiredOnCreate(), Rule::enum(VehicleClass::class)],
            'status' => ['sometimes', Rule::enum(VehicleStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'registration_number.unique' => 'Un véhicule avec cette immatriculation existe déjà dans votre flotte.',
        ];
    }
}
