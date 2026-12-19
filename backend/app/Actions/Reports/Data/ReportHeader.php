<?php

namespace App\Actions\Reports\Data;

use Carbon\CarbonImmutable;

/**
 * En-tête affiché dans les exports : entreprise, période et filtres appliqués.
 */
final readonly class ReportHeader
{
    /**
     * @param  list<string>  $filterLabels
     */
    public function __construct(
        public string $title,
        public string $companyName,
        public string $periodLabel,
        public array $filterLabels,
        public CarbonImmutable $generatedAt,
        public string $generatedBy,
    ) {}
}
