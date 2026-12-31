<?php

namespace App\Models;

use App\Enums\ShiftStatus;
use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Affectation. Le statut et ses auteurs ne sont pas assignables en masse : ils sont
 * posés par le service de planning, jamais depuis un formulaire.
 */
class Shift extends Model
{
    use BelongsToBusiness, HasFactory;

    protected $attributes = [
        'status' => 'draft',
        'break_minutes' => 0,
    ];

    protected $fillable = [
        'employee_id',
        'site_id',
        'starts_at',
        'ends_at',
        'break_minutes',
        'duration_minutes',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'validated_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'break_minutes' => 'integer',
            'duration_minutes' => 'integer',
            'status' => ShiftStatus::class,
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
