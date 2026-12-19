<?php

namespace App\Http\Requests\Api\V1\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * Génération de départs récurrents sur une période (grille horaire).
 * Exemple : tous les lundis, mercredis et vendredis à 06:00 et 13:00 du 1er au 31 janvier.
 */
class GenerateDeparturesRequest extends CompanyScopedRequest
{
    public const MAX_PERIOD_DAYS = 92;

    protected function routeResource(): ?Model
    {
        return null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->companyRules(),
            'transport_line_id' => ['required', 'integer', $this->existsInCompany('transport_lines')],
            'vehicle_id' => ['nullable', 'integer', $this->existsInCompany('vehicles')],
            'departure_agency_id' => ['nullable', 'integer', $this->existsInCompany('agencies')],
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => [
                'required', 'date_format:Y-m-d', 'after_or_equal:start_date',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $start = CarbonImmutable::createFromFormat('Y-m-d', $this->string('start_date')->toString());

                    if ($start !== null && $start->diffInDays(CarbonImmutable::parse((string) $value)) > self::MAX_PERIOD_DAYS) {
                        $fail('La période ne peut pas dépasser '.self::MAX_PERIOD_DAYS.' jours.');
                    }
                },
            ],
            'days_of_week' => ['required', 'array', 'min:1', 'max:7'],
            'days_of_week.*' => ['integer', 'between:1,7', 'distinct'],
            'times' => ['required', 'array', 'min:1', 'max:12'],
            'times.*' => ['date_format:H:i', 'distinct'],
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
            'days_of_week.*.between' => 'Les jours vont de 1 (lundi) à 7 (dimanche).',
            'times.*.date_format' => 'Les horaires doivent être au format HH:MM (ex. 06:30).',
        ];
    }
}
