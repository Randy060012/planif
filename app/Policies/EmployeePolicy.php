<?php

namespace App\Policies;

class EmployeePolicy extends BusinessResourcePolicy
{
    protected function viewAction(): string
    {
        return 'employees.view';
    }

    protected function manageAction(): string
    {
        return 'employees.manage';
    }
}
