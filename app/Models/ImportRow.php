<?php

namespace App\Models;

use App\Enums\ImportRowStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ligne tampon d'un import. Sans `business_id` : toujours y accéder par
 * `$import->rows()`, l'import étant lui-même cloisonné.
 */
class ImportRow extends Model
{
    use HasFactory;

    protected $fillable = [
        'row_number',
        'raw_data',
        'normalized_data',
        'status',
        'employee_id',
        'previous_values',
        'messages',
    ];

    protected function casts(): array
    {
        return [
            'raw_data' => 'array',
            'normalized_data' => 'array',
            'previous_values' => 'array',
            'messages' => 'array',
            'status' => ImportRowStatus::class,
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(Import::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
