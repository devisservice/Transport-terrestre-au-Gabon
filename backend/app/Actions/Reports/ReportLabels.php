<?php

namespace App\Actions\Reports;

use App\Models\Agency;
use App\Models\TransportLine;
use App\Models\User;

/**
 * Charge en une requête les libellés des agences et lignes apparaissant dans un rapport.
 * Les identifiants proviennent de requêtes déjà limitées à l'entreprise.
 */
class ReportLabels
{
    public const ONLINE_SALES = 'Vente en ligne';

    public const NO_AGENCY = 'Sans agence';

    /**
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    public function agencies(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return Agency::withoutGlobalScopes()->whereKey($ids)->pluck('name', 'id')->all();
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    public function users(array $ids): array
    {
        return $ids === [] ? [] : User::query()->whereKey($ids)->pluck('name', 'id')->all();
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    public function lines(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return TransportLine::withoutGlobalScopes()
            ->whereKey($ids)
            ->with(['originCity', 'destinationCity'])
            ->get()
            ->mapWithKeys(fn (TransportLine $line): array => [$line->id => $line->label()])
            ->all();
    }
}
