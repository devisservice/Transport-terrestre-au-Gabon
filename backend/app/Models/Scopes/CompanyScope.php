<?php

namespace App\Models\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Isolation multi-entreprise : limite automatiquement chaque requête aux données
 * de l'entreprise de l'utilisateur connecté.
 *
 * - Utilisateur rattaché à une entreprise : filtre sur son company_id.
 * - Administrateur plateforme (company_id nul) ou requête publique sans utilisateur : aucun filtre.
 */
class CompanyScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $companyId = self::currentCompanyId();

        if ($companyId !== null) {
            $builder->where($model->qualifyColumn('company_id'), $companyId);
        }
    }

    /**
     * Entreprise de l'utilisateur authentifié, sans déclencher de résolution du garde
     * (hasUser) pour éviter toute requête implicite.
     */
    public static function currentCompanyId(): ?int
    {
        if (! Auth::hasUser()) {
            return null;
        }

        $user = Auth::user();

        return $user instanceof User ? $user->company_id : null;
    }
}
