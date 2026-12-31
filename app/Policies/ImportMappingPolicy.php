<?php

namespace App\Policies;

class ImportMappingPolicy extends BusinessResourcePolicy
{
    protected function viewAction(): string
    {
        return 'employees.import';
    }

    protected function manageAction(): string
    {
        return 'employees.import';
    }
}
