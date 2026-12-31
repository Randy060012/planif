<?php

namespace Database\Factories;

use App\Models\Business;
use App\Services\SettingsRepository;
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

    /** Une entreprise a toujours ses réglages : les pages les lisent. */
    public function configure(): static
    {
        return $this->afterCreating(fn (Business $business) => app(SettingsRepository::class)->createDefaults($business, '+33'));
    }
}
