<?php

namespace App\Policies;

use App\Models\Shift;
use App\Models\User;

class ShiftPolicy extends BusinessResourcePolicy
{
    protected function viewAction(): string
    {
        return 'shifts.view';
    }

    protected function manageAction(): string
    {
        return 'shifts.manage';
    }

    public function validate(User $user, Shift $shift): bool
    {
        return $this->update($user, $shift);
    }

    public function cancel(User $user, Shift $shift): bool
    {
        return $this->update($user, $shift);
    }

    public function revertToDraft(User $user, Shift $shift): bool
    {
        return $this->inActiveBusiness($shift) && $this->context->allows($user, 'shifts.revert_to_draft');
    }
}
