<?php

namespace Tests\Support;

use App\Models\Business;
use App\Models\ContractType;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\Site;
use App\Models\User;
use App\Services\Planning\PlanningBoard;
use App\Services\Planning\PlanningService;
use App\Services\Planning\TimeSlot;
use App\Services\SettingsRepository;
use App\Support\Period;

/**
 * Une entreprise, deux sites et un employé, à la semaine du 5 octobre 2026.
 */
trait PlansShifts
{
    protected Business $business;

    protected Site $north;

    protected Site $south;

    protected Employee $employee;

    protected User $author;

    protected function setUpPlanning(string $timezone = 'Europe/Paris'): void
    {
        $this->travelTo('2026-10-01 10:00:00');
        $this->business = $this->newBusiness(['timezone' => $timezone]);
        $this->author = User::factory()->owner()->create();

        $this->inBusiness($this->business, function (): void {
            $this->north = Site::factory()->create(['name' => 'Site Nord']);
            $this->south = Site::factory()->create(['name' => 'Site Sud']);
            $this->employee = $this->newEmployee();
        });
    }

    protected function newEmployee(array $attributes = []): Employee
    {
        return Employee::factory()->create(['home_site_id' => $this->north->id, 'contract_type_id' => ContractType::where('name', 'CDI')->sole()->id, ...$attributes]);
    }

    protected function slot(string $day, string $start = '08:00', string $end = '16:00', int $break = 60, ?Site $site = null): TimeSlot
    {
        return TimeSlot::onDay(Period::day($day, $this->business->timezone), $start, $end, $break, ($site ?? $this->north)->id);
    }

    protected function plan(string $day, string $start = '08:00', string $end = '16:00', int $break = 60, ?Site $site = null, ?Employee $employee = null): Shift
    {
        return $this->inBusiness($this->business, fn () => app(PlanningService::class)->create(($employee ?? $this->employee)->id, $this->slot($day, $start, $end, $break, $site), null, $this->author)[0]);
    }

    protected function set(string $key, mixed $value): void
    {
        $this->inBusiness($this->business, fn () => app(SettingsRepository::class)->set($key, $value));
    }

    /**
     * Badges affichés dans la grille de la semaine.
     *
     * @return list<string>
     */
    protected function badges(string $day = '2026-10-05', ?Employee $employee = null): array
    {
        return $this->inBusiness($this->business, fn () => app(PlanningBoard::class)
            ->rows(Period::week($day, $this->business->timezone))
            ->sole(fn ($row) => $row->employee->is($employee ?? $this->employee))
            ->alertLabels());
    }

    /**
     * @return array<string, mixed>
     */
    protected function form(array $values = []): array
    {
        return [
            'business_id' => $this->business->id,
            'employee_id' => $this->employee->id,
            'site_id' => $this->north->id,
            'days' => ['2026-10-05'],
            'starts_at_time' => '08:00',
            'ends_at_time' => '16:00',
            'break_minutes' => 60,
            ...$values,
        ];
    }
}
