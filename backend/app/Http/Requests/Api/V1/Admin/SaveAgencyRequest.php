<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Models\Agency;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * Création (POST) et modification (PATCH) d'une agence.
 */
class SaveAgencyRequest extends CompanyScopedRequest
{
    protected function routeResource(): ?Model
    {
        $agency = $this->route('agency');

        return $agency instanceof Agency ? $agency : null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->companyRules(),
            'name' => [...$this->requiredOnCreate(), 'string', 'max:150'],
            'city_id' => [...$this->requiredOnCreate(), 'integer', 'exists:cities,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ]{8,20}$/'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
