<?php

namespace Database\Factories;

use App\Enums\ImportRowStatus;
use App\Models\Import;
use App\Models\ImportRow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportRow>
 */
class ImportRowFactory extends Factory
{
    public function definition(): array
    {
        return [
            'import_id' => Import::factory(),
            'row_number' => 2,
            'raw_data' => ['Nom' => 'Martin'],
            'status' => ImportRowStatus::ToCreate,
        ];
    }
}
