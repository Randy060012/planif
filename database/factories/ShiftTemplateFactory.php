<?php

namespace Database\Factories;

use App\Models\ShiftTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShiftTemplate>
 */
class ShiftTemplateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Matin',
            'starts_at_time' => '08:00',
            'ends_at_time' => '16:00',
            'break_minutes' => 60,
            'is_active' => true,
        ];
    }
}
