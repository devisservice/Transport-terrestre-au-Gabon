<?php

namespace App\Actions\User;

use App\Enums\UserRole;
use App\Exceptions\UserManagementException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Crée ou modifie un compte du personnel en garantissant :
 *  - qu'un utilisateur ne peut ni se désactiver ni changer son propre rôle ;
 *  - qu'une entreprise garde toujours au moins un administrateur actif ;
 *  - qu'un compte désactivé ou dont le mot de passe change perd ses jetons de connexion.
 */
class SaveStaffUser
{
    /**
     * @param  array{name: string, email: string, password: string, role: string, phone?: string|null, agency_id?: int|null, is_active?: bool}  $data
     */
    public function create(int $companyId, array $data): User
    {
        return DB::transaction(function () use ($companyId, $data): User {
            $role = UserRole::from($data['role']);

            $user = User::create([
                'company_id' => $companyId,
                'agency_id' => $role === UserRole::AgencyAgent ? ($data['agency_id'] ?? null) : null,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'is_active' => $data['is_active'] ?? true,
            ]);

            $user->assignRole($role->value);

            return $user;
        });
    }

    /**
     * @param  array{name?: string, email?: string, password?: string, role?: string, phone?: string|null, agency_id?: int|null, is_active?: bool}  $data
     */
    public function update(User $actor, User $user, array $data): User
    {
        return DB::transaction(function () use ($actor, $user, $data): User {
            $isSelf = $actor->is($user);
            $isDeactivation = array_key_exists('is_active', $data) && ! (bool) $data['is_active'];
            $newRole = isset($data['role']) ? UserRole::from($data['role']) : null;
            $currentRole = UserRole::tryFrom((string) $user->getRoleNames()->first());

            if ($isSelf && $isDeactivation) {
                throw UserManagementException::cannotDeactivateSelf();
            }

            if ($isSelf && $newRole !== null && $newRole !== $currentRole) {
                throw UserManagementException::cannotChangeOwnRole();
            }

            $losesAdminRights = $currentRole === UserRole::CompanyAdmin
                && (($newRole !== null && $newRole !== UserRole::CompanyAdmin) || $isDeactivation);

            if ($losesAdminRights && $this->activeAdminCount($user) <= 1) {
                throw UserManagementException::lastCompanyAdmin();
            }

            $effectiveRole = $newRole ?? $currentRole;
            $attributes = collect($data)->except('role')->all();

            if ($effectiveRole !== UserRole::AgencyAgent) {
                $attributes['agency_id'] = null;
            }

            $user->update($attributes);

            if ($newRole !== null) {
                $user->syncRoles([$newRole->value]);
            }

            if (isset($data['password']) || $isDeactivation) {
                $user->tokens()->delete();
            }

            return $user;
        });
    }

    /**
     * Compte les administrateurs actifs du transporteur en verrouillant leurs lignes,
     * pour que deux rétrogradations simultanées ne retirent pas le dernier administrateur.
     *
     * PostgreSQL refuse FOR UPDATE avec un COUNT(*) : on verrouille donc les lignes
     * en lisant leurs identifiants, puis on les compte côté PHP.
     */
    private function activeAdminCount(User $user): int
    {
        return User::query()
            ->where('company_id', $user->company_id)
            ->where('is_active', true)
            ->role(UserRole::CompanyAdmin->value)
            ->lockForUpdate()
            ->pluck('id')
            ->count();
    }
}
