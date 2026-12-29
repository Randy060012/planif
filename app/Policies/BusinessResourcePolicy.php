<?php

namespace App\Policies;

use App\Models\User;
use App\Services\BusinessContext;
use Illuminate\Database\Eloquent\Model;

/**
 * Base des policies des données d'entreprise. Les rôles autorisés viennent de
 * config/permissions.php ; le propriétaire passe par Gate::before.
 *
 * Aucune méthode `delete` : on désactive, on ne supprime pas.
 */
abstract class BusinessResourcePolicy
{
    public function __construct(protected readonly BusinessContext $context) {}

    /** Action de config/permissions.php qui permet la consultation. */
    abstract protected function viewAction(): string;

    /** Action de config/permissions.php qui permet l'écriture. */
    abstract protected function manageAction(): string;

    public function viewAny(User $user): bool
    {
        return $this->context->allows($user, $this->viewAction());
    }

    public function view(User $user, Model $model): bool
    {
        return $this->inActiveBusiness($model) && $this->context->allows($user, $this->viewAction());
    }

    public function create(User $user): bool
    {
        return $this->context->allows($user, $this->manageAction());
    }

    public function update(User $user, Model $model): bool
    {
        return $this->inActiveBusiness($model) && $this->context->allows($user, $this->manageAction());
    }

    protected function inActiveBusiness(Model $model): bool
    {
        return $this->context->hasBusiness() && (int) $model->business_id === $this->context->id();
    }
}
