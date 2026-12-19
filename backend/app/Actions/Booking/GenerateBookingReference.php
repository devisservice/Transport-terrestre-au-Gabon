<?php

namespace App\Actions\Booking;

use App\Models\Booking;

/**
 * Génère une référence de réservation courte, lisible au téléphone et unique.
 * Les caractères ambigus (0/O, 1/I/L) sont exclus.
 */
class GenerateBookingReference
{
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private const LENGTH = 8;

    public function handle(): string
    {
        do {
            $reference = '';

            for ($i = 0; $i < self::LENGTH; $i++) {
                $reference .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (Booking::withoutGlobalScopes()->where('reference', $reference)->exists());

        return $reference;
    }
}
