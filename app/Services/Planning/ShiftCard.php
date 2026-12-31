<?php

namespace App\Services\Planning;

use App\Enums\ShiftStatus;
use App\Models\Employee;
use App\Models\Shift;

/**
 * Affectation prête à afficher, avec ses badges calculés à la lecture.
 */
final readonly class ShiftCard
{
    /**
     * @param  list<ShiftIssue>  $issues
     */
    public function __construct(
        public Shift $shift,
        public Employee $employee,
        public TimeSlot $slot,
        public array $issues,
    ) {}

    public function isCancelled(): bool
    {
        return $this->shift->status === ShiftStatus::Cancelled;
    }

    public function isMobile(): bool
    {
        return $this->shift->site_id !== $this->employee->home_site_id;
    }

    public function hasConflict(): bool
    {
        return in_array('Conflit', $this->labels(), true);
    }

    /**
     * @return list<string>
     */
    public function labels(): array
    {
        return array_values(array_unique(array_map(fn (ShiftIssue $issue) => $issue->code->label(), $this->issues)));
    }

    /** Détail des alertes, pour l'infobulle et la page de l'affectation. */
    public function details(): string
    {
        return implode(' ', array_map(fn (ShiftIssue $issue) => $issue->message, $this->issues));
    }
}
