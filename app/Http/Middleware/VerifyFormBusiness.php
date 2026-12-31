<?php

namespace App\Http\Middleware;

use App\Services\BusinessContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Garde-fou des formulaires : le champ caché `business_id` (composant
 * <x-business-field />) doit désigner l'entreprise active. Un deuxième onglet
 * resté sur une autre entreprise ne peut donc pas écrire dans la mauvaise.
 *
 * Un formulaire sans ce champ est refusé : un oubli se voit tout de suite.
 */
class VerifyFormBusiness
{
    public function __construct(private readonly BusinessContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            return $next($request);
        }

        $submitted = $request->input('business_id');

        abort_unless(
            is_scalar($submitted) && (string) $submitted === (string) $this->context->id(),
            409,
            "L'entreprise active a changé. Rechargez la page.",
        );

        // Le champ ne sert qu'à ce contrôle : il n'atteint jamais les données validées.
        $request->request->remove('business_id');
        $request->query->remove('business_id');

        if ($request->isJson()) {
            $request->json()->remove('business_id');
        }

        return $next($request);
    }
}
