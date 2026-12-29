<?php

namespace App\Services\Planning;

use App\Enums\ShiftStatus;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\Site;
use App\Services\BusinessContext;
use App\Services\ContractQuotaService;
use App\Support\Period;
use App\Support\QuotaStatus;

/**
 * Colonne « Résultat » de la page d'affectation pendant la saisie. Les contrôles
 * sont ceux de l'enregistrement, qui les refait de toute façon.
 */
class ShiftPreview
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly ConflictDetectionService $conflicts,
        private readonly ContractQuotaService $quotas,
    ) {}

    /**
     * @param  array<string, mixed>  $input  saisie, éventuellement incomplète
     * @return array{days: list<array<string, mixed>>, minutes: int|null, endsNextDay: bool, quota: QuotaStatus|null, employee: Employee|null, errors: list<string>, alerts: list<ShiftIssue>, single: bool}
     */
    public function build(array $input): array
    {
        $timezone = $this->context->business()->timezone;
        $week = Period::week($input['week'] ?? null, $timezone);
        $shiftId = isset($input['shift']) ? (int) $input['shift'] : null;
        $employee = isset($input['employee_id']) ? Employee::with('contractType')->find($input['employee_id']) : null;
        $site = isset($input['site_id']) ? Site::find($input['site_id']) : null;
        $checked = array_values(array_intersect($input['days'] ?? [], array_map(fn ($day) => $day->toDateString(), $week->days())));

        $slots = [];

        if (isset($input['starts_at_time'], $input['ends_at_time'])) {
            foreach ($checked as $day) {
                $slots[] = TimeSlot::onDay(Period::day($day, $timezone), $input['starts_at_time'], $input['ends_at_time'], (int) ($input['break_minutes'] ?? 0), $site->id ?? 0, $shiftId);
            }
        }

        // Sans jour coché, la durée s'affiche quand même.
        $sample = $slots[0] ?? (isset($input['starts_at_time'], $input['ends_at_time'])
            ? TimeSlot::onDay($week->start, $input['starts_at_time'], $input['ends_at_time'], (int) ($input['break_minutes'] ?? 0), 0)
            : null);

        [$errors, $alerts] = $employee && $site ? $this->issues($employee, $site, $slots) : [[], []];
        $extra = array_sum(array_map(fn (TimeSlot $slot) => max(0, $slot->minutes()), $slots));

        return [
            'days' => $this->days($week, $employee, $shiftId, $slots, $checked),
            'minutes' => $sample?->isValid() ? $sample->minutes() : null,
            'endsNextDay' => $sample?->endsNextDay() ?? false,
            'quota' => $employee ? $this->quotas->status($employee, $week, $shiftId, $extra) : null,
            'employee' => $employee,
            'errors' => $errors,
            'alerts' => $alerts,
            'single' => $shiftId !== null,
        ];
    }

    /**
     * @param  list<TimeSlot>  $slots
     * @return array{list<string>, list<ShiftIssue>}
     */
    private function issues(Employee $employee, Site $site, array $slots): array
    {
        [$errors, $alerts] = [[], []];

        foreach ($slots as $index => $slot) {
            $result = $this->conflicts->check($employee, $site, $slot, array_values(array_diff_key($slots, [$index => true])));
            $errors = [...$errors, ...$result->errorMessages()];
            $alerts = [...$alerts, ...$result->alerts];
        }

        return [array_values(array_unique($errors)), array_values(array_unique($alerts, SORT_REGULAR))];
    }

    /**
     * @param  list<TimeSlot>  $slots
     * @param  list<string>  $checked
     * @return list<array<string, mixed>>
     */
    private function days(Period $week, ?Employee $employee, ?int $shiftId, array $slots, array $checked): array
    {
        $existing = $employee === null ? collect() : Shift::where('employee_id', $employee->id)
            ->where('status', '!=', ShiftStatus::Cancelled)
            ->where('starts_at', '>=', $week->startsAt())
            ->where('starts_at', '<', $week->endsAt())
            ->when($shiftId, fn ($shifts) => $shifts->whereKeyNot($shiftId))
            ->orderBy('starts_at')
            ->get()
            ->map(fn (Shift $shift) => TimeSlot::fromShift($shift, $week->timezone()));

        return array_map(fn ($day) => [
            'date' => $day->toDateString(),
            'label' => $day->locale('fr')->isoFormat('ddd D'),
            'existing' => $existing->filter(fn (TimeSlot $slot) => $slot->day() === $day->toDateString())->map(fn (TimeSlot $slot) => $slot->hours())->values()->all(),
            'new' => array_values(array_map(fn (TimeSlot $slot) => $slot->hours(), array_filter($slots, fn (TimeSlot $slot) => $slot->day() === $day->toDateString()))),
            'checked' => in_array($day->toDateString(), $checked, true),
        ], $week->days());
    }
}
