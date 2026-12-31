<?php

namespace App\Services\Businesses;

use App\Models\Business;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Collection;

/**
 * Choix de l'entreprise active, mémorisé en session et revérifié à chaque requête.
 */
class ActiveBusinessSelector
{
    private const SESSION_KEY = 'active_business_id';

    /**
     * @return Collection<int, Business>
     */
    public function available(User $user): Collection
    {
        return Business::accessibleTo($user)->orderBy('name')->get();
    }

    /**
     * Entreprise active, ou null si l'utilisateur doit choisir. Une seule
     * entreprise accessible est choisie automatiquement.
     */
    public function current(User $user, Session $session): ?Business
    {
        $id = $session->get(self::SESSION_KEY);

        // Le rattachement a pu être retiré depuis le choix.
        $business = $id === null ? null : Business::accessibleTo($user)->find($id);

        if ($business === null) {
            $session->forget(self::SESSION_KEY);
            $candidates = Business::accessibleTo($user)->limit(2)->get();
            $business = $candidates->count() === 1 ? $candidates->first() : null;

            if ($business !== null) {
                $this->activate($business, $session);
            }
        }

        return $business;
    }

    public function activate(Business $business, Session $session): void
    {
        $session->put(self::SESSION_KEY, $business->getKey());
    }
}
