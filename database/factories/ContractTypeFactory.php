<?php

namespace Database\Factories;

use App\Models\ContractType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContractType>
 */
class ContractTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('Contrat ####??'),
            'weekly_hours' => 35,
            'monthly_hours' => 151.67,
            'is_active' => true,
        ];
    }
}
