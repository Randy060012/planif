<?php

namespace App\Providers;

use App\Models\Business;
use App\Models\ContractType;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\ShiftTemplate;
use App\Models\Site;
use App\Models\User;
use App\Observers\AuditObserver;
use App\Services\AuditLogService;
use App\Services\BusinessContext;
use App\View\Composers\LayoutComposer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Une instance par requête ou par job : jamais partagée entre deux jobs.
        $this->app->scoped(BusinessContext::class);
        $this->app->scoped(AuditLogService::class);
    }

    public function boot(): void
    {
        // Hors production, une requête N+1 ou un attribut non assignable lève une erreur.
        Model::shouldBeStrict(! $this->app->isProduction());

        Password::defaults(fn () => Password::min(10));

        foreach ([Business::class, Site::class, ContractType::class, ShiftTemplate::class, Employee::class, Shift::class] as $audited) {
            $audited::observe(AuditObserver::class);
        }

        // Un utilisateur qui ne fait pas partie de l'entreprise active répond 404.
        Route::bind('member', fn (string $id) => $this->app->make(BusinessContext::class)->business()->users()->findOrFail((int) $id));

        View::composer('layouts.app', LayoutComposer::class);

        Gate::before(fn (User $user) => $user->is_owner ? true : null);

        foreach (array_keys(config('permissions')) as $action) {
            Gate::define($action, fn (User $user) => $this->app->make(BusinessContext::class)->allows($user, $action));
        }
    }
}
