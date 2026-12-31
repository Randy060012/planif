<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\User;

/**
 * Créer, modifier et désactiver une entreprise est réservé au propriétaire, qui
 * passe par Gate::before : tous les autres sont refusés ici.
 */
class BusinessPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Business $business): bool
    {
        return false;
    }
}
