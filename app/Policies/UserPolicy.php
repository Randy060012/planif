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
}
