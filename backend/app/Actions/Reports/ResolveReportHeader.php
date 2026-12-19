<?php

namespace App\Actions\Reports;

use App\Actions\Reports\Data\ReportFilters;
use App\Actions\Reports\Data\ReportHeader;
use App\Models\Company;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Construit l'en-tête lisible d'un export à partir des filtres et de l'utilisateur.
 */
class ResolveReportHeader
{
    public function __construct(private ReportLabels $labels) {}

    public function handle(string $title, ReportFilters $filters, User $user): ReportHeader
    {
        $companyId = $user->company_id ?? $filters->companyId;
        $companyName = $companyId !== null
            ? (string) Company::query()->whereKey($companyId)->value('name')
            : 'Toutes les entreprises';

        $filterLabels = [];

        if ($filters->agencyId !== null) {
            $filterLabels[] = 'Agence : '.($this->labels->agencies([$filters->agencyId])[$filters->agencyId] ?? '—');
        }

        if ($filters->transportLineId !== null) {
            $filterLabels[] = 'Ligne : '.($this->labels->lines([$filters->transportLineId])[$filters->transportLineId] ?? '—');
        }

        return new ReportHeader(
            title: $title,
            companyName: $companyName,
            periodLabel: 'Du '.$filters->from->format('d/m/Y').' au '.$filters->to->format('d/m/Y'),
            filterLabels: $filterLabels,
            generatedAt: CarbonImmutable::now(),
            generatedBy: $user->name,
        );
    }
}
