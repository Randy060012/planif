<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public const PASSWORD = 'mot-de-passe-test';

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => self::PASSWORD,
            'remember_token' => null,
            'is_owner' => false,
            'is_active' => true,
        ];
    }

    public function owner(): static
    {
        return $this->state(['is_owner' => true]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /** Invitation non acceptée. */
    public function pending(): static
    {
        return $this->state(['password' => null]);
    }
}
