<?php

namespace App\Exceptions;

/**
 * Règles de gestion des comptes du personnel.
 */
class UserManagementException extends BusinessRuleException
{
    public static function cannotDeactivateSelf(): self
    {
        return new self('Vous ne pouvez pas désactiver votre propre compte.', 'cannot_deactivate_self', 422);
    }

    public static function cannotChangeOwnRole(): self
    {
        return new self('Vous ne pouvez pas modifier votre propre rôle.', 'cannot_change_own_role', 422);
    }

    public static function lastCompanyAdmin(): self
    {
        return new self('L\'entreprise doit garder au moins un administrateur actif.', 'last_company_admin', 422);
    }
}
