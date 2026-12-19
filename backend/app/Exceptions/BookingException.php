<?php

namespace App\Exceptions;

/**
 * Erreur métier de réservation ou d'embarquement, rendue en JSON avec un code stable
 * que les applications clientes (Flutter) peuvent mapper vers un message dédié.
 */
class BookingException extends BusinessRuleException
{
    public static function departureClosedForSale(): self
    {
        return new self('Les ventes sont fermées pour ce départ.', 'departure_closed', 422);
    }

    /**
     * @param  list<int>  $seatNumbers
     */
    public static function seatsUnavailable(array $seatNumbers = []): self
    {
        $message = $seatNumbers === []
            ? 'Un ou plusieurs sièges viennent d\'être réservés. Veuillez choisir d\'autres places.'
            : 'Siège(s) déjà réservé(s) : '.implode(', ', $seatNumbers).'.';

        return new self($message, 'seats_unavailable');
    }

    public static function notEnoughSeats(int $available): self
    {
        return new self("Places insuffisantes : il reste {$available} place(s) sur ce départ.", 'not_enough_seats');
    }

    public static function invalidSeat(int $seatNumber, int $seatCount): self
    {
        return new self("Le siège {$seatNumber} n'existe pas (sièges 1 à {$seatCount}).", 'invalid_seat', 422);
    }

    public static function duplicateSeat(): self
    {
        return new self('Le même siège ne peut pas être attribué à deux passagers.', 'duplicate_seat', 422);
    }

    public static function infantWithoutAdult(): self
    {
        return new self('Chaque bébé doit être accompagné d\'un adulte dans la même réservation.', 'infant_without_adult', 422);
    }

    public static function notPayable(): self
    {
        return new self('Cette réservation ne peut plus être payée (annulée, expirée ou déjà confirmée).', 'booking_not_payable');
    }

    public static function notCancellable(): self
    {
        return new self('Cette réservation est déjà annulée ou expirée.', 'booking_not_cancellable');
    }

    public static function cancellationTooLate(int $deadlineHours): self
    {
        return new self("Annulation impossible : elle doit être faite au moins {$deadlineHours} h avant le départ.", 'cancellation_too_late', 422);
    }

    public static function refundAlreadyPaid(): self
    {
        return new self('Ce remboursement a déjà été rendu au voyageur.', 'refund_already_paid');
    }

    public static function ticketsNotIssued(): self
    {
        return new self('Les billets sont disponibles une fois la réservation payée.', 'tickets_not_issued');
    }

    public static function wrongAmount(int $expected): self
    {
        return new self("Montant incorrect : {$expected} FCFA attendus.", 'wrong_amount', 422);
    }

    public static function ticketNotPaid(): self
    {
        return new self('Billet non payé : la réservation est en attente de paiement.', 'ticket_not_paid', 422);
    }

    public static function ticketAlreadyBoarded(string $boardedAt): self
    {
        return new self("Billet déjà utilisé : passager embarqué le {$boardedAt}.", 'ticket_already_boarded');
    }

    public static function ticketCancelled(): self
    {
        return new self('Billet annulé : embarquement refusé.', 'ticket_cancelled', 422);
    }

    public static function departureNotBoardable(): self
    {
        return new self('Ce départ n\'est pas ouvert à l\'embarquement (annulé ou terminé).', 'departure_not_boardable', 422);
    }
}
