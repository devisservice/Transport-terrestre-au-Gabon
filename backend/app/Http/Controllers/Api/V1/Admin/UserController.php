<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\User\SaveStaffUser;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\SaveUserRequest;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Comptes du personnel de l'entreprise. Un compte n'est jamais supprimé (traçabilité des ventes) :
 * on le désactive.
 */
class UserController extends Controller
{
    private const RELATIONS = ['roles.permissions', 'permissions', 'agency', 'company'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'role' => ['nullable', Rule::enum(UserRole::class)],
            'is_active' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $users = $this->visibleUsers($request)
            ->when($request->filled('role'), fn (Builder $query) => $query->role($request->string('role')->toString()))
            ->when($request->has('is_active'), fn (Builder $query) => $query->where('is_active', $request->boolean('is_active')))
            ->with(self::RELATIONS)
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($request->integer('per_page', 20));

        return UserResource::collection($users);
    }

    public function store(SaveUserRequest $request, SaveStaffUser $saveStaffUser): JsonResponse
    {
        /** @var array{name: string, email: string, password: string, role: string, phone?: string|null, agency_id?: int|null, is_active?: bool} $data */
        $data = $request->safe()->except('company_id');

        $user = $saveStaffUser->create((int) $request->targetCompanyId(), $data);

        return UserResource::make($user->load(self::RELATIONS))->response()->setStatusCode(201);
    }

    public function show(Request $request, int $user): UserResource
    {
        return UserResource::make($this->visibleUsers($request)->with(self::RELATIONS)->findOrFail($user));
    }

    public function update(SaveUserRequest $request, User $user, SaveStaffUser $saveStaffUser): UserResource
    {
        $this->visibleUsers($request)->findOrFail($user->id);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{name?: string, email?: string, password?: string, role?: string, phone?: string|null, agency_id?: int|null, is_active?: bool} $data */
        $data = $request->validated();

        return UserResource::make($saveStaffUser->update($actor, $user, $data)->load(self::RELATIONS));
    }

    /**
     * Le modèle User n'a pas de scope global (il sert à l'authentification) :
     * l'isolation par entreprise est appliquée ici explicitement.
     *
     * @return Builder<User>
     */
    private function visibleUsers(Request $request): Builder
    {
        /** @var User $actor */
        $actor = $request->user();

        return User::query()->when(
            ! $actor->isPlatformAdmin(),
            fn (Builder $query) => $query->where('company_id', $actor->company_id),
        );
    }
}
