<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Double authentification obligatoire pour les administrateurs (décision 46), facultative pour les autres.
 * Remplace le middleware de Filament, qui l'imposerait à tout le personnel.
 */
class EnsureAdminTwoFactorIsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Filament::auth()->user();

        if ($user instanceof User && $user->requiresTwoFactor() && ! $user->hasTwoFactor()) {
            return redirect()->guest((string) Filament::getSetUpRequiredMultiFactorAuthenticationUrl());
        }

        return $next($request);
    }
}
