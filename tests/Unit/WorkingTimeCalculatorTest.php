<?php

namespace Tests\Unit;

use App\Services\WorkingTimeCalculator;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class WorkingTimeCalculatorTest extends TestCase
{
    public function test_duration_is_end_minus_start_minus_break(): void
    {
        $this->assertSame(420, $this->minutes('2026-10-05 08:00', '2026-10-05 16:00', 60));
        $this->assertSame(450, $this->minutes('2026-10-05 22:00', '2026-10-06 06:00', 30));
    }

    public function test_a_night_of_clock_change_counts_real_hours(): void
    {
        // Nuit du 25 octobre 2026 à Paris : une heure de plus.
        $this->assertSame(540, $this->minutes('2026-10-24 22:00', '2026-10-25 06:00', 0, 'Europe/Paris'));
        $this->assertSame(480, $this->minutes('2026-10-24 22:00', '2026-10-25 06:00', 0, 'Africa/Abidjan'));
    }

    public function test_a_null_or_negative_duration_is_refused(): void
    {
        foreach ([['08:00', '08:00', 0], ['16:00', '08:00', 0], ['08:00', '09:00', 60], ['08:00', '09:00', -5]] as [$start, $end, $break]) {
            try {
                $this->minutes("2026-10-05 {$start}", "2026-10-05 {$end}", $break);
                $this->fail("{$start}-{$end} pause {$break} aurait dû être refusé.");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    private function minutes(string $start, string $end, int $break, string $timezone = 'UTC'): int
    {
        $zone = new DateTimeZone($timezone);

        return (new WorkingTimeCalculator)->minutes(new DateTimeImmutable($start, $zone), new DateTimeImmutable($end, $zone), $break);
    }
}
