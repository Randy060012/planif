<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Session ouverte (pilote `database`), pour fermer toutes celles d'un compte.
 */
class Session extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $fillable = [];

    protected $hidden = ['payload'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
