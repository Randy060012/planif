<?php

namespace App\Http\Middleware;

use App\Services\BusinessContext;
use App\Services\Businesses\ActiveBusinessSelector;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fixe l'entreprise active de la requête, avant la liaison des modèles : une
 * donnée d'une autre entreprise répond donc 404.
 */
class SetCurrentBusiness
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly ActiveBusinessSelector $selector,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->context->forget();

        $business = $this->selector->current($request->user(), $request->session());

        if ($business === null) {
            abort_if($request->expectsJson(), 409, 'Aucune entreprise active.');

            return redirect()->guest(route('business.choose'));
        }

        $this->context->set($business);

        return $next($request);
    }

    public function terminate(): void
    {
        app(BusinessContext::class)->forget();
    }
}
