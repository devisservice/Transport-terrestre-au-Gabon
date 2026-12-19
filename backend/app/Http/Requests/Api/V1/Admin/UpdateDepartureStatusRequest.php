<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\DepartureStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Avancement d'un départ : embarquement, parti, arrivé.
 * L'annulation passe par POST /departures/{departure}/cancel.
 */
class UpdateDepartureStatusRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(DepartureStatus::class)->except([DepartureStatus::Cancelled])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.enum' => 'Statut invalide. Pour annuler un départ, utilisez l\'action d\'annulation.',
        ];
    }
}
