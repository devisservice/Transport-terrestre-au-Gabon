<?php

namespace App\Filament\Support;

use App\Exceptions\BusinessRuleException;
use Closure;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;

/**
 * Exécute une action métier depuis le panneau. Une règle refusée (siège pris, délai dépassé...)
 * devient une notification claire au lieu d'une page d'erreur, et le formulaire reste ouvert.
 */
class BusinessAction
{
    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    public static function run(Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (BusinessRuleException $exception) {
            Notification::make()->danger()->title('Action impossible')->body($exception->getMessage())->send();

            throw new Halt;
        }
    }
}
