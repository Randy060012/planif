<?php

namespace Database\Factories;

use App\Models\Business;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'code' => fake()->unique()->bothify('ENT-####??'),
            'sector' => 'Hôtellerie',
            'timezone' => 'Europe/Paris',
            'is_active' => true,
        ];
    }
}
