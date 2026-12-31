<?php

namespace App\Models\Concerns;

use App\Services\BusinessContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class BusinessScope implements Scope
{
    /**
     * Lève NoActiveBusinessException sans entreprise active (échec fermé).
     */
    public function apply(Builder $builder, Model $model): void
    {
        $builder->where($model->qualifyColumn('business_id'), app(BusinessContext::class)->id());
    }
}
