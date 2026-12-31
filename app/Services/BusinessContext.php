<?php

namespace App\Services;

use App\Enums\Role;
use App\Exceptions\NoActiveBusinessException;
use App\Models\Business;
use App\Models\User;

/**
 * Entreprise active et droits associés. Une seule instance par requête ou par job.
 */
class BusinessContext
{
    private ?Business $business = null;

    /** @var array<int, Role|null> rôle par utilisateur, dans l'entreprise active */
    private array $roles = [];

    public function set(Business $business): void
    {
        $this->business = $business;
        $this->roles = [];
    }

    public function forget(): void
    {
        $this->business = null;
        $this->roles = [];
    }

    public function hasBusiness(): bool
    {
        return $this->business !== null;
    }

    public function business(): Business
    {
        return $this->business ?? throw new NoActiveBusinessException;
    }

    public function id(): int
    {
        return $this->business()->getKey();
    }

    /**
     * Rôle lu dans `business_user` pour l'entreprise active, ou null si
     * l'utilisateur n'y est pas rattaché.
     */
    public function roleOf(User $user): ?Role
    {
        if ($this->business === null) {
            return null;
        }

        if (! array_key_exists($user->getKey(), $this->roles)) {
            $this->roles[$user->getKey()] = $user->businesses()
                ->whereKey($this->business->getKey())
                ->first()?->pivot->role;
        }

        return $this->roles[$user->getKey()];
    }

    /**
     * L'utilisateur peut-il faire cette action (config/permissions.php) dans
     * l'entreprise active ? Le propriétaire est traité par Gate::before.
     */
    public function allows(User $user, string $action): bool
    {
        $role = $this->roleOf($user);

        return $role !== null
            && in_array($role->value, config('permissions')[$action] ?? [], true);
    }

    /**
     * Exécute un traitement dans une entreprise donnée (jobs, seeders, tests),
     * puis rétablit le contexte précédent, même en cas d'erreur.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function runAs(Business $business, callable $callback): mixed
    {
        [$previousBusiness, $previousRoles] = [$this->business, $this->roles];
        $this->set($business);

        try {
            return $callback();
        } finally {
            [$this->business, $this->roles] = [$previousBusiness, $previousRoles];
        }
    }
}
