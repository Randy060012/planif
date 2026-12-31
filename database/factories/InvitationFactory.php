<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->pending(),
            'email' => fake()->unique()->safeEmail(),
            'role' => Role::Planificateur,
            'token_hash' => hash('sha256', Str::random(64)),
            'expires_at' => now()->addHours(48),
            'invited_by' => User::factory(),
        ];
    }
}
