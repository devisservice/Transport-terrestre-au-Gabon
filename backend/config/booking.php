<?php

/*
|--------------------------------------------------------------------------
| Règles de réservation
|--------------------------------------------------------------------------
|
| Valeurs décidées par l'équipe le 9 décembre 2026
| (numéros de question du rapport « Informations manquantes »).
|
*/

return [

    // Durée (minutes) pendant laquelle un siège reste bloqué en attente de paiement en ligne (question 12).
    'payment_hold_minutes' => (int) env('BOOKING_PAYMENT_HOLD_MINUTES', 15),

    // Fermeture des ventes (minutes) avant l'heure de départ (question 11).
    'sales_close_minutes_before_departure' => (int) env('BOOKING_SALES_CLOSE_MINUTES', 60),

    // Nombre maximal de passagers par réservation.
    'max_passengers_per_booking' => (int) env('BOOKING_MAX_PASSENGERS', 10),

    // Réduction enfant, en pourcentage du prix adulte (question 20). Les bébés voyagent gratuitement.
    'child_discount_percent' => (int) env('BOOKING_CHILD_DISCOUNT_PERCENT', 50),

    // Délai minimal (heures) avant le départ pour annuler une réservation payée (question 10).
    'cancellation_deadline_hours' => (int) env('BOOKING_CANCELLATION_DEADLINE_HOURS', 24),

    // Frais retenus (%) quand le voyageur annule (question 10). Aucun frais si le transporteur annule le départ.
    'cancellation_fee_percent' => (int) env('BOOKING_CANCELLATION_FEE_PERCENT', 10),

];
