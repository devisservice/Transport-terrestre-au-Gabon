<?php

namespace App\Http\Resources\V1;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Utilisateur connecté, avec son rôle et ses permissions pour adapter l'interface.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'is_active' => $this->is_active,
            'role' => $this->getRoleNames()->first(),
            'role_label' => UserRole::tryFrom((string) $this->getRoleNames()->first())?->label(),
            'roles' => $this->getRoleNames(),
            'permissions' => $this->isPlatformAdmin()
                ? array_map(fn (Permission $permission): string => $permission->value, Permission::cases())
                : $this->getAllPermissions()->pluck('name'),
            'company' => CompanyResource::make($this->whenLoaded('company')),
            'agency' => AgencyResource::make($this->whenLoaded('agency')),
        ];
    }
}
