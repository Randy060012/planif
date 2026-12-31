<?php

namespace App\Policies;

use App\Models\User;
use App\Services\BusinessContext;

/**
 * Gestion des utilisateurs de l'entreprise active.
 */
class UserPolicy
{
    public function __construct(private readonly BusinessContext $context) {}

    public function viewAny(User $user): bool
    {
        return $this->context->allows($user, 'users.manage');
    }

    public function create(User $user): bool
    {
        return $this->context->allows($user, 'users.manage');
    }

    public function update(User $user, User $target): bool
    {
        return ! $target->is_owner
            && $this->context->allows($user, 'users.manage')
            && $this->context->roleOf($target) !== null;
    }

    /**
     * Désactiver un compte ou réinitialiser son mot de passe touche toutes ses
     * entreprises : un responsable ne le peut que si la personne n'a que la sienne.
     * Le propriétaire passe par Gate::before.
     */
    public function manageAccount(User $user, User $target): bool
    {
        return $this->update($user, $target) && $target->businesses()->count() === 1;
    }
}
