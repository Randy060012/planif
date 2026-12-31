<?php

namespace App\Policies;

class ContractTypePolicy extends BusinessResourcePolicy
{
    protected function viewAction(): string
    {
        return 'contract_types.view';
    }

    protected function manageAction(): string
    {
        return 'contract_types.manage';
    }
}
