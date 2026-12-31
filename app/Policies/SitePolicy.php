<?php

namespace App\Policies;

class SitePolicy extends BusinessResourcePolicy
{
    protected function viewAction(): string
    {
        return 'sites.view';
    }

    protected function manageAction(): string
    {
        return 'sites.manage';
    }
}
