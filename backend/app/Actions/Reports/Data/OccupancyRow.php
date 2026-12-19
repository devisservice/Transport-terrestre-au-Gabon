<?php

namespace App\Actions\Reports\Data;

/**
 * Remplissage d'un groupe de départs (une ligne) ou d'un départ.
 */
final readonly class OccupancyRow
{
    public function __construct(
        public string $key,
        public string $label,
        public int $departures,
        public int $seatsOffered,
        public int $seatsSold,
    ) {}

    /**
     * Taux de remplissage en pourcentage, arrondi à 0,1.
     */
    public function rate(): float
    {
        return $this->seatsOffered === 0 ? 0.0 : round($this->seatsSold * 100 / $this->seatsOffered, 1);
    }

    /**
     * @return array{key: string, label: string, departures: int, seats_offered: int, seats_sold: int, occupancy_rate: float}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'departures' => $this->departures,
            'seats_offered' => $this->seatsOffered,
            'seats_sold' => $this->seatsSold,
            'occupancy_rate' => $this->rate(),
        ];
    }
}
