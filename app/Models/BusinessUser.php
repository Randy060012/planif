<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Rattachement d'un utilisateur à une entreprise, avec son rôle.
 */
class BusinessUser extends Pivot
{
    public $incrementing = true;

    protected $table = 'business_user';

    // Requis par attach() ; le rôle vient toujours d'un service, jamais d'un formulaire brut.
    protected $fillable = [
        'role',
    ];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
        ];
    }
}
