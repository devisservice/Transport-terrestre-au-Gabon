<?php

namespace App\Enums;

/**
 * Permissions fines du back-office et leur attribution par rôle.
 * L'administrateur plateforme passe toutes les vérifications (Gate::before).
 */
enum Permission: string
{
    case ManageCompany = 'manage-company';
    case ManageNetwork = 'manage-network';
    case SellTickets = 'sell-tickets';
    case CancelBookings = 'cancel-bookings';
    case BoardPassengers = 'board-passengers';
    case ViewReports = 'view-reports';

    /**
     * Permissions accordées à chaque rôle (valeur par défaut, voir question 31 du rapport).
     *
     * @return list<self>
     */
    public static function forRole(UserRole $role): array
    {
        return match ($role) {
            UserRole::SuperAdmin, UserRole::CompanyAdmin => self::cases(),
            UserRole::Supervisor => [self::ManageNetwork, self::SellTickets, self::CancelBookings, self::BoardPassengers, self::ViewReports],
            UserRole::AgencyAgent => [self::SellTickets, self::BoardPassengers],
        };
    }
}
