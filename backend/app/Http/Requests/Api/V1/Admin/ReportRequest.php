<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Actions\Reports\Data\ReportFilters;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtres des rapports : période obligatoire (366 jours maximum), agence et ligne facultatives.
 * Pour les exports, format = pdf ou xlsx.
 */
class ReportRequest extends FormRequest
{
    public const MAX_PERIOD_DAYS = 366;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();

        return [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => [
                'required', 'date_format:Y-m-d', 'after_or_equal:from',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $from = CarbonImmutable::createFromFormat('Y-m-d', $this->string('from')->toString());

                    if ($from !== null && $from->diffInDays(CarbonImmutable::parse((string) $value)) > self::MAX_PERIOD_DAYS) {
                        $fail('La période d\'un rapport ne peut pas dépasser '.self::MAX_PERIOD_DAYS.' jours.');
                    }
                },
            ],
            'agency_id' => ['nullable', 'integer'],
            'transport_line_id' => ['nullable', 'integer'],
            'company_id' => $user instanceof User && $user->isPlatformAdmin()
                ? ['nullable', 'integer', 'exists:companies,id']
                : ['prohibited'],
            'format' => ['sometimes', 'in:pdf,xlsx'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'format.in' => 'Format d\'export invalide : pdf ou xlsx.',
            'to.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'from' => 'date de début',
            'to' => 'date de fin',
            'format' => 'format',
        ];
    }

    public function filters(): ReportFilters
    {
        return ReportFilters::forDates(
            $this->string('from')->toString(),
            $this->string('to')->toString(),
            $this->filled('agency_id') ? $this->integer('agency_id') : null,
            $this->filled('transport_line_id') ? $this->integer('transport_line_id') : null,
            $this->filled('company_id') ? $this->integer('company_id') : null,
        );
    }

    public function exportFormat(): string
    {
        return $this->string('format', 'pdf')->toString();
    }
}
