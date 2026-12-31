<?php

namespace Database\Factories;

use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Site>
 */
class SiteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Site '.fake()->city(),
            'code' => fake()->unique()->bothify('S-####??'),
            'is_active' => true,
        ];
    }
}
