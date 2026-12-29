<?php

namespace App\Providers;

use App\Models\User;
use App\Services\BusinessContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Une instance par requête ou par job : jamais partagée entre deux jobs.
        $this->app->scoped(BusinessContext::class);
    }

    public function boot(): void
    {
        // Hors production, une requête N+1 ou un attribut non assignable lève une erreur.
        Model::shouldBeStrict(! $this->app->isProduction());

        Password::defaults(fn () => Password::min(10));

        Gate::before(fn (User $user) => $user->is_owner ? true : null);

        foreach (array_keys(config('permissions')) as $action) {
            Gate::define($action, fn (User $user) => $this->app->make(BusinessContext::class)->allows($user, $action));
        }
    }
}
