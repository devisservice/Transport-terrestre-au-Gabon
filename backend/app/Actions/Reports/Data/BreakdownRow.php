<?php

namespace App\Actions\Reports\Data;

/**
 * Ligne d'une ventilation (par jour, agence, ligne, moyen de paiement...).
 */
final readonly class BreakdownRow
{
    public function __construct(
        public string $key,
        public string $label,
        public int $count,
        public int $amount,
    ) {}

    /**
     * @return array{key: string, label: string, count: int, amount: int}
     */
    public function toArray(): array
    {
        return ['key' => $this->key, 'label' => $this->label, 'count' => $this->count, 'amount' => $this->amount];
    }
}
