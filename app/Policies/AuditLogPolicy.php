<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\BusinessContext;

/**
 * Lecture seule : aucune méthode d'écriture.
 */
class AuditLogPolicy
{
    public function __construct(private readonly BusinessContext $context) {}

    public function viewAny(User $user): bool
    {
        return $this->context->allows($user, 'audit.view');
    }

    public function view(User $user, AuditLog $log): bool
    {
        return $this->context->hasBusiness()
            && (int) $log->business_id === $this->context->id()
            && $this->viewAny($user);
    }
}
