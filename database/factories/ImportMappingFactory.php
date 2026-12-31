<?php

namespace Database\Factories;

use App\Models\ImportMapping;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportMapping>
 */
class ImportMappingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('Correspondance ####'),
            'mapping' => ['Nom' => 'last_name'],
            'created_by' => User::factory(),
        ];
    }
}
