<?php

namespace App\Services\Planning;

use App\Enums\ShiftStatus;
use App\Exceptions\ShiftRejected;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\Site;
use App\Models\User;
use App\Services\BusinessContext;
use App\Services\WorkingTimeCalculator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Seul chemin d'écriture des affectations. Chaque enregistrement verrouille
 * d'abord la ligne de l'employé : deux saisies simultanées passent l'une après
 * l'autre, et la seconde voit la première.
 */
class PlanningService
{
    private const ATTEMPTS = 3;

    public function __construct(
        private readonly BusinessContext $context,
        private readonly ConflictDetectionService $conflicts,
        private readonly WorkingTimeCalculator $calculator,
    ) {}

    /**
     * Crée une affectation en brouillon.
     *
     * @return array{Shift, ShiftCheckResult}
     *
     * @throws ShiftRejected
     */
    public function create(int $employeeId, TimeSlot $slot, ?string $notes, User $by): array
    {
        return DB::transaction(function () use ($employeeId, $slot, $notes, $by): array {
            [$employee, $result] = $this->lockAndCheck($employeeId, $slot);

            $shift = new Shift($this->attributes($employee, $slot, $notes));
            $shift->creator()->associate($by);
            $shift->save();

            return [$shift, $result];
        }, self::ATTEMPTS);
    }

    /**
     * Modifie une affectation sans changer son statut.
     *
     * @throws ShiftRejected
     */
    public function update(Shift $shift, int $employeeId, TimeSlot $slot, ?string $notes): ShiftCheckResult
    {
        return DB::transaction(function () use ($shift, $employeeId, $slot, $notes): ShiftCheckResult {
            [$employee, $result] = $this->lockAndCheck($employeeId, $slot);
            $current = $this->lock($shift, [ShiftStatus::Draft, ShiftStatus::Validated]);
            $current->update($this->attributes($employee, $slot, $notes));

            return $result;
        }, self::ATTEMPTS);
    }

    public function validate(Shift $shift, User $by): void
    {
        DB::transaction(function () use ($shift, $by): void {
            $current = $this->lock($shift, [ShiftStatus::Draft]);
            $slot = TimeSlot::fromShift($current, $this->context->business()->timezone);

            // Une affectation devenue impossible se corrige avant d'être validée.
            if ($conflict = $this->conflicts->conflict($current, $current->employee, $current->site, $slot)) {
                throw new ShiftRejected(new ShiftCheckResult([$conflict]));
            }

            $current->status = ShiftStatus::Validated;
            $current->validated_at = now();
            $current->validator()->associate($by);
            $current->save();
        });
    }

    public function revertToDraft(Shift $shift): void
    {
        DB::transaction(function () use ($shift): void {
            $current = $this->lock($shift, [ShiftStatus::Validated]);
            $current->status = ShiftStatus::Draft;
            $current->validated_at = null;
            $current->validator()->dissociate();
            $current->save();
        });
    }

    public function cancel(Shift $shift, User $by): void
    {
        DB::transaction(function () use ($shift, $by): void {
            $current = $this->lock($shift, [ShiftStatus::Draft, ShiftStatus::Validated]);
            $current->status = ShiftStatus::Cancelled;
            $current->cancelled_at = now();
            $current->canceller()->associate($by);
            $current->save();
        });
    }

    /**
     * Une affectation par créneau, chacune dans sa transaction : un refus
     * n'annule pas les autres.
     *
     * @param  list<TimeSlot>  $slots
     */
    public function createMany(Employee $employee, array $slots, ?string $notes, User $by): PlanningReport
    {
        $report = new PlanningReport;

        foreach ($slots as $slot) {
            $this->attempt($report, $employee, $slot, $notes, $by);
        }

        return $report;
    }

    /**
     * Copie des affectations en les décalant de jours entiers, toujours en brouillon.
     *
     * @param  Collection<int, Shift>  $shifts  avec leur employé
     */
    public function copy(Collection $shifts, int $days, User $by): PlanningReport
    {
        $report = new PlanningReport;
        $timezone = $this->context->business()->timezone;

        foreach ($shifts as $shift) {
            $this->attempt($report, $shift->employee, TimeSlot::fromShift($shift, $timezone)->addDays($days), $shift->notes, $by);
        }

        return $report;
    }

    private function attempt(PlanningReport $report, Employee $employee, TimeSlot $slot, ?string $notes, User $by): void
    {
        $label = "{$employee->first_name} {$employee->last_name}, {$slot->dayLabel()}, {$slot->hours()} : ";

        try {
            [$shift, $result] = $this->create($employee->id, $slot, $notes, $by);
            $report->created[] = $shift;

            foreach ($result->alertMessages() as $message) {
                $report->alerts[] = $label.$message;
            }
        } catch (ShiftRejected $rejected) {
            $report->refusals[] = $label.implode(' ', $rejected->result->errorMessages());
        }
    }

    /**
     * @return array{Employee, ShiftCheckResult}
     */
    private function lockAndCheck(int $employeeId, TimeSlot $slot): array
    {
        $employee = Employee::whereKey($employeeId)->lockForUpdate()->firstOrFail();
        $employee->load('contractType');
        $result = $this->conflicts->check($employee, Site::findOrFail($slot->siteId), $slot);

        if ($result->hasErrors()) {
            throw new ShiftRejected($result);
        }

        return [$employee, $result];
    }

    /**
     * Relit l'affectation sous verrou et vérifie que l'action a encore un sens.
     *
     * @param  list<ShiftStatus>  $expected
     */
    private function lock(Shift $shift, array $expected): Shift
    {
        if (! $this->context->business()->is_active) {
            throw ValidationException::withMessages(['planning' => 'Cette entreprise est désactivée : son planning est en consultation seule.']);
        }

        $current = Shift::whereKey($shift->id)->lockForUpdate()->firstOrFail();

        if (! in_array($current->status, $expected, true)) {
            throw ValidationException::withMessages(['planning' => "Le statut de cette affectation a changé entre-temps. Rien n'a été modifié."]);
        }

        return $current->load(['employee', 'site']);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(Employee $employee, TimeSlot $slot, ?string $notes): array
    {
        return [
            'employee_id' => $employee->id,
            'site_id' => $slot->siteId,
            'starts_at' => $slot->start->utc(),
            'ends_at' => $slot->end->utc(),
            'break_minutes' => $slot->breakMinutes,
            'duration_minutes' => $this->calculator->minutes($slot->start, $slot->end, $slot->breakMinutes),
            'notes' => $notes,
        ];
    }
}
