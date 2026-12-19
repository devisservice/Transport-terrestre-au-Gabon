<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Création et modification d'un transporteur par l'administrateur plateforme.
 * Avec un logo, envoyer la modification en POST multipart avec _method=PATCH
 * (PHP ne lit pas les fichiers d'une vraie requête PATCH).
 */
class SaveCompanyRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $required = $this->route('company') === null ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'max:150'],
            'legal_name' => ['nullable', 'string', 'max:150'],
            'tax_id' => [$required, 'string', 'max:50'],
            'rccm' => [$required, 'string', 'max:50'],
            'logo' => [$required, 'image', 'mimes:png,jpg,jpeg', 'max:2048', 'dimensions:max_width=2000,max_height=2000'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ]{8,20}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'ticket_terms' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'logo.image' => 'Le logo doit être une image PNG ou JPG.',
            'logo.mimes' => 'Le logo doit être une image PNG ou JPG.',
            'logo.max' => 'Le logo ne doit pas dépasser 2 Mo.',
            'logo.dimensions' => 'Le logo ne doit pas dépasser 2000 × 2000 pixels.',
        ];
    }
}
