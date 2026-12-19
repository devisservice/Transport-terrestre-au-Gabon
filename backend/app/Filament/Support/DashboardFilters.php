<?php

namespace App\Filament\Support;

use App\Actions\Reports\Data\ReportFilters;
use Carbon\CarbonImmutable;

/**
 * Convertit les filtres du tableau de bord en filtres de rapport.
 * Par défaut : du premier jour du mois à aujourd'hui, 366 jours au maximum.
 */
class DashboardFilters
{
    private const MAX_PERIOD_DAYS = 366;

    /**
     * @param  array<string, mixed>|null  $filters
     */
    public static function toReport(?array $filters): ReportFilters
    {
        $id = fn (string $key): ?int => filled($filters[$key] ?? null) ? (int) $filters[$key] : null;

        $to = self::date($filters['to'] ?? null) ?? CarbonImmutable::today();
        $from = self::date($filters['from'] ?? null) ?? $to->startOfMonth();
        $from = $from->isAfter($to) ? $to : $from->max($to->subDays(self::MAX_PERIOD_DAYS));

        return ReportFilters::forDates(
            $from->toDateString(),
            $to->toDateString(),
            $id('agency_id'),
            $id('transport_line_id'),
            CurrentUser::isPlatformAdmin() ? $id('company_id') : null,
        );
    }

    private static function date(mixed $value): ?CarbonImmutable
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1 ? CarbonImmutable::parse($value) : null;
    }
}
