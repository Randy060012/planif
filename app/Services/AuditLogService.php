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

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function log(string $action, Model $entity, ?array $old = null, ?array $new = null, ?Business $business = null, ?User $user = null): AuditLog
    {
        $log = new AuditLog([
            'action' => $action,
            'entity_type' => $entity->getTable(),
            'entity_id' => $entity->getKey(),
            'old_values' => $old === null ? null : Arr::except($old, self::SECRET_KEYS),
            'new_values' => $new === null ? null : Arr::except($new, self::SECRET_KEYS),
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
        $log->business()->associate($business);
        $log->user()->associate($user ?? auth()->user());
        $log->save();

        return $log;
    }
}
