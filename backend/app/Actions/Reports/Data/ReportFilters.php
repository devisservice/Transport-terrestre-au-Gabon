<?php

namespace App\Actions\Reports\Data;

use Carbon\CarbonImmutable;

/**
 * Filtres communs aux rapports : période (bornes incluses) et filtres facultatifs.
 * companyId ne sert qu'à l'administrateur plateforme ; le personnel est déjà limité
 * à son entreprise par le scope multi-entreprise.
 */
final readonly class ReportFilters
{
    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
        public ?int $agencyId = null,
        public ?int $transportLineId = null,
        public ?int $companyId = null,
    ) {}

    public static function forDates(string $from, string $to, ?int $agencyId = null, ?int $transportLineId = null, ?int $companyId = null): self
    {
        return new self(
            CarbonImmutable::parse($from)->startOfDay(),
            CarbonImmutable::parse($to)->endOfDay(),
            $agencyId,
            $transportLineId,
            $companyId,
        );
    }

    /**
     * Suffixe de nom de fichier : 2026-12-01_2026-12-31.
     */
    public function fileSuffix(): string
    {
        return $this->from->format('Y-m-d').'_'.$this->to->format('Y-m-d');
    }

    /**
     * @return array{from: string, to: string, agency_id: int|null, transport_line_id: int|null, company_id: int|null}
     */
    public function toArray(): array
    {
        return [
            'from' => $this->from->toDateString(),
            'to' => $this->to->toDateString(),
            'agency_id' => $this->agencyId,
            'transport_line_id' => $this->transportLineId,
            'company_id' => $this->companyId,
        ];
    }
}
