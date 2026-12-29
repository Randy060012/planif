<?php

namespace App\Services\Accounts;

use App\Enums\Role;
use App\Models\Session;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\BusinessContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Rattachements et état des comptes, dans l'entreprise active.
 */
class AccountService
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly AuditLogService $audit,
    ) {}

    public function attach(User $user, Role $role, ?User $by = null): void
    {
        $business = $this->context->business();
        $business->users()->syncWithoutDetaching([$user->id => ['role' => $role]]);
        $this->audit->log('attached', $user, new: ['name' => $user->name, 'role' => $role->value], business: $business, user: $by);
    }

    public function changeRole(User $user, Role $role): void
    {
        $previous = $this->context->roleOf($user);

        if ($previous === $role) {
            return;
        }

        $business = $this->context->business();
        $business->users()->updateExistingPivot($user->id, ['role' => $role]);
        $this->audit->log('updated', $user, ['role' => $previous?->value], ['role' => $role->value], $business);
        // Le rôle est mémorisé pour la requête : on le relit.
        $this->context->set($business);
    }

    public function detach(User $user): void
    {
        $business = $this->context->business();
        $role = $this->context->roleOf($user);
        $business->users()->detach($user);
        $this->audit->log('detached', $user, old: ['name' => $user->name, 'role' => $role?->value], business: $business);
        $this->context->set($business);
    }

    public function setActive(User $user, bool $active): void
    {
        DB::transaction(function () use ($user, $active): void {
            $user->is_active = $active;
            $user->save();

            if (! $active) {
                $this->closeSessions($user);
            }

            $this->audit->log($active ? 'activated' : 'deactivated', $user, ['is_active' => ! $active], ['is_active' => $active], $this->context->business());
        });
    }

    /** Ferme toutes les sessions ouvertes du compte. */
    public function closeSessions(User $user): void
    {
        $user->setRememberToken(Str::random(60));
        $user->save();
        Session::where('user_id', $user->id)->delete();
    }
}
