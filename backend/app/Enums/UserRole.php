<?php

namespace App\Enums;

use App\Enums\Concerns\HasFrenchLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Rôles des utilisateurs du back-office.
 */
enum UserRole: string implements HasLabel
{
    use HasFrenchLabel;

    case SuperAdmin = 'super_admin';
    case CompanyAdmin = 'company_admin';
    case Supervisor = 'supervisor';
    case AgencyAgent = 'agency_agent';

    /**
     * Libellé français affiché dans les interfaces.
     */
    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Administrateur plateforme',
            self::CompanyAdmin => 'Administrateur transporteur',
            self::Supervisor => 'Superviseur',
            self::AgencyAgent => "Agent d'agence",
        };
    }

    /**
     * Rôles attribuables au personnel d'une entreprise (jamais l'administrateur plateforme).
     *
     * @return list<self>
     */
    public static function staffRoles(): array
    {
        return [self::CompanyAdmin, self::Supervisor, self::AgencyAgent];
    }
}
