<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Hors production : signale les requêtes N+1 (lazy loading) et les attributs inexistants.
        Model::shouldBeStrict(! $this->app->isProduction());

        // L'administrateur plateforme passe toutes les autorisations.
        Gate::before(fn (User $user): ?bool => $user->isPlatformAdmin() ? true : null);

        // Actions réservées à l'administrateur plateforme (accordées par Gate::before ci-dessus).
        Gate::define('manage-platform', fn (User $user): bool => false);

        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(5)->by($request->string('email')->lower()->append('|', (string) $request->ip())->toString()));

        RateLimiter::for('public-booking', fn (Request $request): Limit => Limit::perMinute(10)->by((string) $request->ip()));
    }
}
