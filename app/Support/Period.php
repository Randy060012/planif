<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * Semaine ISO ou mois, dans le fuseau d'une entreprise. Les bornes en UTC
 * servent aux requêtes : début inclus, fin exclue.
 */
final readonly class Period
{
    private function __construct(
        public string $type,
        public CarbonImmutable $start,
        public CarbonImmutable $end,
    ) {}

    public static function week(CarbonImmutable|string|null $date, string $timezone): self
    {
        $start = self::day($date, $timezone)->startOfWeek(CarbonImmutable::MONDAY);

        return new self('semaine', $start, $start->addWeek());
    }

    public static function month(CarbonImmutable|string|null $date, string $timezone): self
    {
        $start = self::day($date, $timezone)->startOfMonth();

        return new self('mois', $start, $start->addMonthNoOverflow());
    }

    public static function of(?string $type, CarbonImmutable|string|null $date, string $timezone): self
    {
        return $type === 'mois' ? self::month($date, $timezone) : self::week($date, $timezone);
    }

    /** Une date illisible vaut aujourd'hui. */
    public static function day(CarbonImmutable|string|null $date, string $timezone): CarbonImmutable
    {
        if ($date instanceof CarbonImmutable) {
            return $date->setTimezone($timezone)->startOfDay();
        }

        try {
            $day = $date === null ? null : CarbonImmutable::createFromFormat('!Y-m-d', $date, $timezone);
        } catch (Throwable) {
            $day = null;
        }

        return ($day ?: CarbonImmutable::now($timezone))->startOfDay();
    }

    public function startsAt(): CarbonImmutable
    {
        return $this->start->utc();
    }

    public function endsAt(): CarbonImmutable
    {
        return $this->end->utc();
    }

    public function timezone(): string
    {
        return $this->start->getTimezone()->getName();
    }

    public function isWeek(): bool
    {
        return $this->type === 'semaine';
    }

    public function previous(): self
    {
        return self::of($this->type, $this->isWeek() ? $this->start->subWeek() : $this->start->subMonthNoOverflow(), $this->timezone());
    }

    public function next(): self
    {
        return self::of($this->type, $this->end, $this->timezone());
    }

    public function contains(CarbonImmutable $moment): bool
    {
        return $moment >= $this->start && $moment < $this->end;
    }

    /**
     * @return list<CarbonImmutable>
     */
    public function days(): array
    {
        $days = [];

        for ($day = $this->start; $day < $this->end; $day = $day->addDay()) {
            $days[] = $day;
        }

        return $days;
    }

    public function title(): string
    {
        return $this->isWeek()
            ? 'Semaine '.$this->start->isoWeek()
            : mb_convert_case($this->start->locale('fr')->isoFormat('MMMM YYYY'), MB_CASE_TITLE);
    }

    public function label(): string
    {
        if (! $this->isWeek()) {
            return $this->title();
        }

        $last = $this->end->subDay();
        $from = $this->start->locale('fr')->isoFormat($this->start->isSameMonth($last) ? 'Do' : ($this->start->isSameYear($last) ? 'Do MMMM' : 'Do MMMM YYYY'));

        return $this->title().', du '.$from.' au '.$last->locale('fr')->isoFormat('Do MMMM YYYY');
    }
}
