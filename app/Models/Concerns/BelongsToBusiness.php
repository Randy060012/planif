<?php

namespace App\Models\Concerns;

use App\Exceptions\BusinessMismatchException;
use App\Models\Business;
use App\Services\BusinessContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cloisonne un modèle dans l'entreprise active : lecture filtrée, `business_id`
 * renseigné à la création, écriture refusée dans une autre entreprise.
 */
trait BelongsToBusiness
{
    public static function bootBelongsToBusiness(): void
    {
        static::addGlobalScope(new BusinessScope);

        static::creating(function (Model $model): void {
            $model->business_id ??= app(BusinessContext::class)->id();
        });

        $guard = function (Model $model): void {
            if ((int) $model->business_id !== app(BusinessContext::class)->id()) {
                throw new BusinessMismatchException;
            }
        };

        static::creating($guard);
        static::updating($guard);
        static::deleting($guard);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
