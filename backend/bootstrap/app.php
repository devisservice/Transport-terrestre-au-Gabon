<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Messages d'erreur API uniformes et en français : { message, code }.
        $exceptions->render(fn (AuthenticationException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'Authentification requise.', 'code' => 'unauthenticated'], 401)
            : null);

        $exceptions->render(fn (AccessDeniedHttpException|AuthorizationException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'Vous n\'avez pas les droits pour cette action.', 'code' => 'forbidden'], 403)
            : null);

        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'Ressource introuvable.', 'code' => 'not_found'], 404)
            : null);

        $exceptions->render(fn (TooManyRequestsHttpException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'Trop de tentatives. Réessayez dans une minute.', 'code' => 'too_many_requests'], 429)
            : null);
    })->create();
