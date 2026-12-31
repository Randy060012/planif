<?php

namespace App\Models;

use App\Enums\EmployeeStatus;
use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use BelongsToBusiness, HasFactory;

    protected $fillable = [
        'matricule',
        'first_name',
        'last_name',
        'phone',
        'email',
        'home_site_id',
        'contract_type_id',
        'weekly_hours_override',
        'monthly_hours_override',
        'start_date',
        'end_date',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'weekly_hours_override' => 'decimal:2',
            'monthly_hours_override' => 'decimal:2',
            'status' => EmployeeStatus::class,
        ];
    }

    public function homeSite(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'home_site_id');
    }

    public function contractType(): BelongsTo
    {
        return $this->belongsTo(ContractType::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(Import::class);
    }

    /**
     * Quota applicable, en heures : celui de l'employé, sinon celui du contrat.
     */
    public function weeklyQuota(): float
    {
        return (float) ($this->weekly_hours_override ?? $this->contractType->weekly_hours);
    }

    public function monthlyQuota(): float
    {
        return (float) ($this->monthly_hours_override ?? $this->contractType->monthly_hours);
    }
}
