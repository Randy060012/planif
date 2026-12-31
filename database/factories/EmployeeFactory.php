<?php

namespace Database\Factories;

use App\Enums\EmployeeStatus;
use App\Models\ContractType;
use App\Models\Employee;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'matricule' => fake()->unique()->numerify('EMP-######'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'home_site_id' => Site::factory(),
            'contract_type_id' => ContractType::factory(),
            'start_date' => '2020-01-01',
            'status' => EmployeeStatus::Active,
        ];
    }
}
