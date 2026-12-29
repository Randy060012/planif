<?php

namespace App\Policies;

class SettingPolicy extends BusinessResourcePolicy
{
    protected function viewAction(): string
    {
        return 'settings.manage';
    }

    protected function manageAction(): string
    {
        return 'settings.manage';
    }
}
