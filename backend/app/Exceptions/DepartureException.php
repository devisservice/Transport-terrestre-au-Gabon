<?php

namespace App\Exceptions;

/**
 * Règles de gestion des départs (back-office).
 */
class DepartureException extends BusinessRuleException
{
    public static function invalidTransition(string $from, string $to): self
    {
        return new self("Impossible de passer un départ de l'état « {$from} » à « {$to} ».", 'invalid_departure_transition', 422);
    }

    public static function alreadyCancelled(): self
    {
        return new self('Ce départ est déjà annulé.', 'departure_already_cancelled');
    }

    public static function notEditable(): self
    {
        return new self('Seul un départ programmé peut être modifié.', 'departure_not_editable', 422);
    }

    public static function vehicleTooSmall(int $seatCount, int $highestSoldSeat): self
    {
        return new self("Ce véhicule n'a que {$seatCount} places alors que le siège {$highestSoldSeat} est déjà vendu.", 'vehicle_too_small', 422);
    }

    public static function vehicleUnavailable(): self
    {
        return new self('Ce véhicule n\'est pas en service (maintenance ou hors service).', 'vehicle_unavailable', 422);
    }

    public static function seatCountRequired(): self
    {
        return new self('Indiquez un véhicule ou un nombre de places pour ce départ.', 'seat_count_required', 422);
    }
}
