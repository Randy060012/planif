<?php

namespace App\Policies;

class ShiftTemplatePolicy extends BusinessResourcePolicy
{
    protected function viewAction(): string
    {
        return 'shift_templates.view';
    }

    protected function manageAction(): string
    {
        return 'shift_templates.manage';
    }
}
