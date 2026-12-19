<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Authentification du personnel par jeton Bearer (Sanctum).
 */
class AuthController extends Controller
{
    public function login(LoginRequest $request, AppAuthentication $twoFactor): JsonResponse
    {
        $user = User::query()->where('email', $request->string('email')->lower()->toString())->first();

        if ($user === null || ! Hash::check($request->string('password')->toString(), $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Adresse email ou mot de passe incorrect.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => 'Votre compte est désactivé. Contactez votre administrateur.',
            ]);
        }

        $this->checkTwoFactor($request, $user, $twoFactor);

        $token = $user->createToken($request->string('device_name')->toString())->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => UserResource::make($user->load(['company', 'agency'])),
        ]);
    }

    /**
     * Même exigence que dans le panneau : sans ce contrôle, l'API permettrait à un administrateur
     * de contourner la double authentification avec son seul mot de passe.
     */
    private function checkTwoFactor(LoginRequest $request, User $user, AppAuthentication $twoFactor): void
    {
        if (! $user->hasTwoFactor()) {
            if ($user->requiresTwoFactor()) {
                throw new BusinessRuleException('Activez d\'abord la double authentification dans le panneau d\'administration.', 'two_factor_setup_required', 403);
            }

            return;
        }

        if (! $request->filled('two_factor_code')) {
            throw new BusinessRuleException('Saisissez le code de votre application d\'authentification.', 'two_factor_required', 422);
        }

        $code = $request->string('two_factor_code')->toString();

        if (! $twoFactor->verifyCode($code, $user->getAppAuthenticationSecret(), shouldPreventCodeReuse: true)) {
            throw ValidationException::withMessages(['two_factor_code' => 'Code de double authentification incorrect ou expiré.']);
        }
    }

    public function me(Request $request): UserResource
    {
        /** @var User $user */
        $user = $request->user();

        return UserResource::make($user->load(['company', 'agency']));
    }

    public function logout(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->noContent();
    }
}
