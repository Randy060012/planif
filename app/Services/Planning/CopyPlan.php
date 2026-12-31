<?php

namespace App\Services\Planning;

use App\Enums\ShiftStatus;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\Site;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Affectations à copier et décalage en jours. Les annulées ne sont jamais copiées.
 */
final readonly class CopyPlan
{
    /**
     * @param  Collection<int, Shift>  $shifts
     */
    private function __construct(
        public Collection $shifts,
        public int $days,
        public string $title,
    ) {}

    public static function shift(Shift $shift, CarbonImmutable $target): self
    {
        $source = CarbonImmutable::instance($shift->starts_at)->setTimezone($target->getTimezone());

        return new self(
            collect([$shift])->reject(fn (Shift $shift) => $shift->status === ShiftStatus::Cancelled)->values(),
            self::between($source, $target),
            "Affectation de {$shift->employee->first_name} {$shift->employee->last_name}, vers le {$target->format('d/m/Y')}",
        );
    }

    public static function day(Employee $employee, CarbonImmutable $source, CarbonImmutable $target): self
    {
        return new self(
            self::read($source, $source->addDay(), fn (Builder $shifts) => $shifts->where('employee_id', $employee->id)),
            self::between($source, $target),
            "Journée du {$source->format('d/m/Y')} de {$employee->first_name} {$employee->last_name}, vers le {$target->format('d/m/Y')}",
        );
    }

    public static function week(?Site $site, Period $source, Period $target): self
    {
        return new self(
            self::read($source->start, $source->end, fn (Builder $shifts) => $shifts->when($site, fn (Builder $query) => $query->where('site_id', $site->id))),
            self::between($source->start, $target->start),
            ($site->name ?? 'Tous les sites').', '.$source->label().' vers '.$target->label(),
        );
    }

    /** Jours du calendrier, sans tenir compte des changements d'heure. */
    private static function between(CarbonImmutable $source, CarbonImmutable $target): int
    {
        return (int) CarbonImmutable::parse($source->toDateString(), 'UTC')->diffInDays(CarbonImmutable::parse($target->toDateString(), 'UTC'));
    }

    /**
     * @return Collection<int, Shift>
     */
    private static function read(CarbonImmutable $from, CarbonImmutable $to, callable $filter): Collection
    {
        return Shift::with(['employee', 'site'])
            ->where('status', '!=', ShiftStatus::Cancelled)
            ->where('starts_at', '>=', $from->utc())
            ->where('starts_at', '<', $to->utc())
            ->tap($filter)
            ->orderBy('starts_at')->orderBy('id')
            ->get();
    }
}
