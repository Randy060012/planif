<?php

namespace App\Services\Planning;

use App\Enums\EmployeeStatus;
use App\Enums\ShiftIssueCode;
use App\Enums\ShiftStatus;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\Site;
use App\Services\BusinessContext;
use App\Services\ContractQuotaService;
use App\Services\SettingsRepository;
use App\Support\Period;
use Illuminate\Support\Collection;

/**
 * Contrôles d'une affectation, avant enregistrement et à la lecture.
 */
class ConflictDetectionService
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly SettingsRepository $settings,
        private readonly ContractQuotaService $quotas,
    ) {}

    /**
     * @param  list<TimeSlot>  $pending  autres créneaux envisagés pour le même employé
     */
    public function check(Employee $employee, Site $site, TimeSlot $slot, array $pending = []): ShiftCheckResult
    {
        $business = $this->context->business();

        if ($employee->business_id !== $business->id || $site->business_id !== $business->id) {
            return new ShiftCheckResult([new ShiftIssue(ShiftIssueCode::CrossBusiness, "L'employé et le site doivent appartenir à l'entreprise active.")]);
        }

        $issues = [];

        if (! $business->is_active) {
            $issues[] = new ShiftIssue(ShiftIssueCode::BusinessInactive, 'Cette entreprise est désactivée : aucune affectation ne peut être ajoutée.');
        }

        if (! $slot->isValid()) {
            $issues[] = new ShiftIssue(ShiftIssueCode::InvalidRange, 'La fin doit suivre le début et la pause être plus courte que la durée.');

            return new ShiftCheckResult($issues);
        }

        if (! $site->is_active) {
            $issues[] = new ShiftIssue(ShiftIssueCode::SiteInactive, "{$site->name} est inactif : il n'accepte plus d'affectation.");
        }

        if ($reason = $this->unavailability($employee, $slot, checkStatus: true)) {
            $issues[] = new ShiftIssue(ShiftIssueCode::EmployeeUnavailable, $reason);
        }

        $around = $this->around($employee, $slot);

        foreach ($around as $shift) {
            $other = TimeSlot::fromShift($shift, $business->timezone);

            if ($slot->overlaps($other)) {
                $issues[] = new ShiftIssue(ShiftIssueCode::Overlap, sprintf(
                    'Cet employé a déjà une affectation de %s à %s le %s sur %s.',
                    $other->start->format('H:i'), $other->end->format('H:i'), $other->start->format('d/m'), $shift->site->name,
                ));
            }
        }

        foreach ($pending as $other) {
            if ($slot->overlaps($other)) {
                $issues[] = new ShiftIssue(ShiftIssueCode::Overlap, "Deux créneaux demandés se chevauchent le {$other->start->format('d/m')}.");
            }
        }

        return new ShiftCheckResult([
            ...$issues,
            ...$this->quotaIssues($employee, $slot, $pending),
            ...$this->ruleAlerts($slot, [...$around->map(fn (Shift $shift) => TimeSlot::fromShift($shift, $business->timezone))->values(), ...$pending]),
        ]);
    }

    /**
     * Affectation existante qui enfreint une règle bloquante après coup. Un site
     * ou un employé désactivé ne gêne que les affectations à venir.
     */
    public function conflict(Shift $shift, Employee $employee, Site $site, TimeSlot $slot): ?ShiftIssue
    {
        if ($shift->status === ShiftStatus::Cancelled) {
            return null;
        }

        $isUpcoming = $slot->end->isFuture();

        if ($isUpcoming && ! $site->is_active) {
            return new ShiftIssue(ShiftIssueCode::SiteInactive, "{$site->name} est inactif.");
        }

        $reason = $this->unavailability($employee, $slot, checkStatus: $isUpcoming);

        return $reason === null ? null : new ShiftIssue(ShiftIssueCode::EmployeeUnavailable, $reason);
    }

    private function unavailability(Employee $employee, TimeSlot $slot, bool $checkStatus): ?string
    {
        $name = "{$employee->first_name} {$employee->last_name}";

        return match (true) {
            $checkStatus && $employee->status !== EmployeeStatus::Active => "{$name} est inactif.",
            $slot->day() < $employee->start_date->toDateString() => "Le contrat de {$name} commence le {$employee->start_date->format('d/m/Y')}.",
            $employee->end_date !== null && $slot->day() > $employee->end_date->toDateString() => "Le contrat de {$name} s'est terminé le {$employee->end_date->format('d/m/Y')}.",
            default => null,
        };
    }

    /**
     * @param  list<TimeSlot>  $pending
     * @return list<ShiftIssue>
     */
    private function quotaIssues(Employee $employee, TimeSlot $slot, array $pending): array
    {
        $code = $this->settings->boolean('quota_overrun_blocking') ? ShiftIssueCode::QuotaBlocking : ShiftIssueCode::QuotaExceeded;
        $timezone = $this->context->business()->timezone;
        $issues = [];

        foreach ([Period::week($slot->start, $timezone), Period::month($slot->start, $timezone)] as $period) {
            $extra = $slot->minutes();

            foreach ($pending as $other) {
                $extra += $period->contains($other->start) ? $other->minutes() : 0;
            }

            $status = $this->quotas->status($employee, $period, $slot->shiftId, $extra);

            if ($status->isOver()) {
                $issues[] = new ShiftIssue($code, "Dépassement : {$status->label()} ({$period->title()}).");
            }
        }

        return $issues;
    }

    /**
     * Alertes du créneau, et celles qu'il provoque sur le suivant.
     *
     * @param  list<TimeSlot>  $others
     * @return list<ShiftIssue>
     */
    private function ruleAlerts(TimeSlot $slot, array $others): array
    {
        $rules = WorkingTimeRules::fromSettings($this->settings);
        $with = $rules->alerts([$slot, ...$others]);
        $without = $rules->alerts($others);
        $alerts = $with[0];

        foreach ($without as $index => $known) {
            foreach ($with[$index + 1] as $alert) {
                if (in_array($alert->code, [ShiftIssueCode::RestMin, ShiftIssueCode::Travel], true) && ! in_array($alert, $known)) {
                    $alerts[] = $alert;
                }
            }
        }

        return $alerts;
    }

    /**
     * Affectations proches du même employé. Lues avec un verrou : dans une
     * transaction, on voit ainsi ce qu'une autre vient d'enregistrer.
     *
     * @return Collection<int, Shift>
     */
    private function around(Employee $employee, TimeSlot $slot): Collection
    {
        return Shift::with('site')
            ->where('employee_id', $employee->id)
            ->where('status', '!=', ShiftStatus::Cancelled)
            ->where('starts_at', '<', $slot->end->addDays(WorkingTimeRules::WINDOW_DAYS)->utc())
            ->where('ends_at', '>', $slot->start->subDays(WorkingTimeRules::WINDOW_DAYS)->utc())
            ->when($slot->shiftId, fn ($shifts) => $shifts->whereKeyNot($slot->shiftId))
            ->orderBy('starts_at')
            ->lockForUpdate()
            ->get();
    }
}
