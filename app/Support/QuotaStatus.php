<?php

namespace App\Support;

final readonly class QuotaStatus
{
    public function __construct(
        public int $minutes,
        public int $quotaMinutes,
    ) {}

    /** Strictement au-dessus : 100 % exactement n'est pas un dépassement. */
    public function isOver(): bool
    {
        return $this->minutes > $this->quotaMinutes;
    }

    public function difference(): int
    {
        return $this->minutes - $this->quotaMinutes;
    }

    /** Remplissage de la jauge, plafonné à 100. */
    public function percent(): float
    {
        return $this->quotaMinutes === 0 ? 100.0 : round(min(100, $this->minutes / $this->quotaMinutes * 100), 1);
    }

    /** « 37,5 / 35 h ». */
    public function label(): string
    {
        return Format::number($this->minutes / 60).' / '.Format::hours($this->quotaMinutes);
    }
}
