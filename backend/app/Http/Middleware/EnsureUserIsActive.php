<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloque immédiatement un utilisateur désactivé, même s'il possède encore un jeton valide.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $user->is_active) {
            return response()->json([
                'message' => 'Votre compte est désactivé. Contactez votre administrateur.',
                'code' => 'account_disabled',
            ], 403);
        }

        return $next($request);
    }
}
