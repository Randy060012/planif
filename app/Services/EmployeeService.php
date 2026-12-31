<?php

namespace App\Services;

use App\Models\Employee;
use Illuminate\Support\Facades\DB;

class EmployeeService
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly MatriculeGenerator $matricules,
    ) {}

    /**
     * @param  array<string, mixed>  $data  données validées
     */
    public function create(array $data): Employee
    {
        return DB::transaction(function () use ($data): Employee {
            $data['matricule'] ??= $this->matricules->next();

            return $this->context->business()->employees()->create($data);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Employee $employee, array $data): void
    {
        // Un matricule vidé garde l'ancien : il est obligatoire en base.
        $data['matricule'] ??= $employee->matricule;
        $employee->update($data);
    }
}
