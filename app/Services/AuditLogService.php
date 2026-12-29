<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * Écrit le journal d'audit. Les valeurs secrètes n'y entrent jamais.
 */
class AuditLogService
{
    private const SECRET_KEYS = ['password', 'remember_token', 'token', 'token_hash'];

    private bool $muted = false;

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function log(string $action, Model $entity, ?array $old = null, ?array $new = null, ?Business $business = null, ?User $user = null): void
    {
        if ($this->muted) {
            return;
        }

        $log = new AuditLog([
            'action' => $action,
            'entity_type' => $entity->getTable(),
            'entity_id' => $entity->getKey(),
            'old_values' => $old === null ? null : Arr::except($old, self::SECRET_KEYS),
            'new_values' => $new === null ? null : Arr::except($new, self::SECRET_KEYS),
            'ip_address' => app()->runningInConsole() && ! app()->runningUnitTests() ? null : request()->ip(),
        ]);
        $log->business()->associate($business);
        $log->user()->associate($user ?? auth()->user());
        $log->save();
    }

    /**
     * Suspend le journal pendant un traitement qui écrit lui-même une ligne de
     * synthèse (création d'entreprise, import, démonstration).
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function muted(callable $callback): mixed
    {
        $previous = $this->muted;
        $this->muted = true;

        try {
            return $callback();
        } finally {
            $this->muted = $previous;
        }
    }
}
