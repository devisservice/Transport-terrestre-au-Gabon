<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Base des requêtes du back-office qui créent ou modifient des données d'une entreprise.
 *
 * Détermine l'entreprise ciblée :
 *  - modification : celle de la ressource de la route ;
 *  - création par un membre du personnel : la sienne ;
 *  - création par l'administrateur plateforme : le champ company_id (obligatoire).
 *
 * Fournit des règles « exists » et « unique » restreintes à cette entreprise, pour qu'aucune
 * référence (ligne, véhicule, agence) ne puisse pointer vers les données d'un autre transporteur.
 */
abstract class CompanyScopedRequest extends FormRequest
{
    /**
     * Ressource modifiée par la requête (null lors d'une création).
     */
    abstract protected function routeResource(): ?Model;

    public function isCreation(): bool
    {
        return $this->routeResource() === null;
    }

    public function targetCompanyId(): ?int
    {
        $resource = $this->routeResource();

        if ($resource !== null) {
            return (int) $resource->getAttribute('company_id');
        }

        $user = $this->user();

        if ($user instanceof User && $user->company_id !== null) {
            return $user->company_id;
        }

        return $this->filled('company_id') ? $this->integer('company_id') : null;
    }

    /**
     * Règle company_id : obligatoire uniquement pour l'administrateur plateforme qui crée.
     *
     * @return array<string, array<mixed>>
     */
    protected function companyRules(): array
    {
        $user = $this->user();
        $isPlatformCreation = $user instanceof User && $user->isPlatformAdmin() && $this->isCreation();

        return [
            'company_id' => $isPlatformCreation
                ? ['required', 'integer', 'exists:companies,id']
                : ['prohibited'],
        ];
    }

    protected function existsInCompany(string $table): Exists
    {
        return Rule::exists($table, 'id')->where('company_id', $this->targetCompanyId());
    }

    protected function uniqueInCompany(string $table, string $column): Unique
    {
        $rule = Rule::unique($table, $column)->where('company_id', $this->targetCompanyId());
        $resource = $this->routeResource();

        return $resource !== null ? $rule->ignore($resource->getKey()) : $rule;
    }

    /**
     * « required » à la création, « sometimes » (champ facultatif) à la modification.
     *
     * @return list<string>
     */
    protected function requiredOnCreate(): array
    {
        return $this->isCreation() ? ['required'] : ['sometimes'];
    }
}
