<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Création (POST) et modification (PATCH) d'un compte du personnel.
 * Un agent d'agence doit être rattaché à une agence de son entreprise.
 */
class SaveUserRequest extends CompanyScopedRequest
{
    protected function routeResource(): ?Model
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('email')) {
            $this->merge(['email' => mb_strtolower(trim($this->string('email')->toString()))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User|null $target */
        $target = $this->routeResource();
        $role = $this->input('role', $target?->getRoleNames()->first());

        return [
            ...$this->companyRules(),
            'name' => [...$this->requiredOnCreate(), 'string', 'max:150'],
            'email' => [...$this->requiredOnCreate(), 'email', 'max:255', Rule::unique('users', 'email')->ignore($target?->id)],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ]{8,20}$/'],
            'password' => [...$this->requiredOnCreate(), 'string', Password::min(8)->letters()->numbers()],
            'role' => [...$this->requiredOnCreate(), Rule::enum(UserRole::class)->only(UserRole::staffRoles())],
            'agency_id' => [
                Rule::requiredIf($role === UserRole::AgencyAgent->value && ($this->isCreation() || $this->has('role'))),
                'nullable', 'integer', $this->existsInCompany('agencies'),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Un compte existe déjà avec cette adresse email.',
            'agency_id.required' => 'Un agent d\'agence doit être rattaché à une agence.',
            'role.enum' => 'Rôle invalide : administrateur transporteur, superviseur ou agent d\'agence.',
        ];
    }
}
