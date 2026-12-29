<?php

namespace App\Models;

use App\Enums\DuplicatePolicy;
use App\Enums\ImportStatus;
use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Import extends Model
{
    use BelongsToBusiness, HasFactory;

    protected $attributes = [
        'status' => 'uploaded',
        'duplicate_policy' => 'skip',
    ];

    protected $fillable = [
        'original_name',
        'mapping',
        'duplicate_policy',
    ];

    protected $hidden = ['stored_path'];

    protected function casts(): array
    {
        return [
            'status' => ImportStatus::class,
            'duplicate_policy' => DuplicatePolicy::class,
            'mapping' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rows(): HasMany
    {
        return $this->hasMany(ImportRow::class);
    }

    /** Import ou annulation en attente dans la file. */
    public function isQueued(): bool
    {
        return isset($this->mapping['queued']);
    }
}
