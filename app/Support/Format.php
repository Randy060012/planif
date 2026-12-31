<?php

namespace App\Support;

/**
 * Affichage des nombres et des durées en français.
 */
final class Format
{
    /** 37.5 => « 37,5 » ; 1342 => « 1 342 ». */
    public static function number(float|int|string $value): string
    {
        $formatted = number_format((float) $value, 2, ',', "\u{202F}");

        return str_contains($formatted, ',') ? rtrim(rtrim($formatted, '0'), ',') : $formatted;
    }

    /** 2250 => « 37,5 h ». */
    public static function hours(int $minutes): string
    {
        return self::number($minutes / 60)."\u{00A0}h";
    }

    /** 435 => « 7 h 15 ». */
    public static function duration(int $minutes): string
    {
        return intdiv($minutes, 60)."\u{00A0}h\u{00A0}".str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT);
    }

    /** Écart signé, « +7 h » ou « −5 h ». */
    public static function difference(int $minutes): string
    {
        return match (true) {
            $minutes > 0 => '+'.self::hours($minutes),
            $minutes < 0 => "\u{2212}".self::hours(-$minutes),
            default => self::hours(0),
        };
    }
}
