<?php

namespace Database\Factories;

use App\Enums\ShiftStatus;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shift>
 */
class ShiftFactory extends Factory
{
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'site_id' => Site::factory(),
            'starts_at' => '2026-10-05 08:00:00',
            'ends_at' => '2026-10-05 16:00:00',
            'break_minutes' => 60,
            'duration_minutes' => 420,
            'status' => ShiftStatus::Draft,
            'created_by' => User::factory(),
        ];
    }
}
