<?php

namespace App\Services\Planning;

use App\Models\Shift;
use App\Support\ClockTime;
use Carbon\CarbonImmutable;

/**
 * Créneau en heure locale de l'entreprise, enregistré ou seulement envisagé.
 */
final readonly class TimeSlot
{
    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public int $breakMinutes,
        public int $siteId,
        public ?int $shiftId = null,
    ) {}

    public static function fromShift(Shift $shift, string $timezone): self
    {
        return new self(
            CarbonImmutable::instance($shift->starts_at)->setTimezone($timezone),
            CarbonImmutable::instance($shift->ends_at)->setTimezone($timezone),
            $shift->break_minutes,
            $shift->site_id,
            $shift->id,
        );
    }

    /** Une fin avant ou égale au début désigne le lendemain. */
    public static function onDay(CarbonImmutable $day, string $start, string $end, int $breakMinutes, int $siteId, ?int $shiftId = null): self
    {
        $endDay = ClockTime::minutes($end) <= ClockTime::minutes($start) ? $day->addDay() : $day;

        return new self($day->setTimeFromTimeString($start), $endDay->setTimeFromTimeString($end), $breakMinutes, $siteId, $shiftId);
    }

    /** Même horaire d'horloge, décalé de jours entiers : 08:00 reste 08:00 même si l'heure change. */
    public function addDays(int $days): self
    {
        return new self($this->start->addDays($days), $this->end->addDays($days), $this->breakMinutes, $this->siteId);
    }

    public function day(): string
    {
        return $this->start->toDateString();
    }

    public function grossMinutes(): int
    {
        return intdiv($this->end->getTimestamp() - $this->start->getTimestamp(), 60);
    }

    public function minutes(): int
    {
        return $this->grossMinutes() - $this->breakMinutes;
    }

    public function isValid(): bool
    {
        return $this->breakMinutes >= 0 && $this->minutes() > 0;
    }

    public function endsNextDay(): bool
    {
        return ! $this->start->isSameDay($this->end);
    }

    public function overlaps(self $other): bool
    {
        return $this->start < $other->end && $this->end > $other->start;
    }

    public function hours(): string
    {
        return $this->start->format('H:i').'-'.$this->end->format('H:i');
    }

    /** « lun. 5 ». */
    public function dayLabel(): string
    {
        return $this->start->locale('fr')->isoFormat('ddd D');
    }
}
