<?php

namespace App\Policies;

class InvitationPolicy extends BusinessResourcePolicy
{
    protected function viewAction(): string
    {
        return 'users.manage';
    }

    protected function manageAction(): string
    {
        return 'users.manage';
    }
}
