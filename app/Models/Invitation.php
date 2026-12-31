<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Invitation d'un utilisateur. Le rôle, le jeton et les auteurs sont posés par le
 * service d'invitation, jamais par assignation en masse.
 */
class Invitation extends Model
{
    use BelongsToBusiness, HasFactory;

    protected $fillable = [
        'email',
        'expires_at',
    ];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}
