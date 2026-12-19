<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Consultation publique d'une réservation : la référence seule ne suffit pas,
 * le téléphone du voyageur sert de second facteur.
 */
class ShowPublicBookingRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string'],
        ];
    }

    public function normalizedPhone(): string
    {
        return str_replace(' ', '', $this->string('phone')->toString());
    }
}
