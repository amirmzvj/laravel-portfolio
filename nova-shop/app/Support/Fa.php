<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;

class Fa
{
    /** Convert Latin digits to Persian digits. */
    public static function digits(string|int|float|null $value): string
    {
        return strtr((string) ($value ?? ''), [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ]);
    }

    /** Format a Toman amount with thousands separators and Persian digits. */
    public static function money(int|float|null $value): string
    {
        return self::digits(number_format((float) ($value ?? 0))) . ' تومان';
    }

    /** Format a rating like 4.8 with Persian digits and a Persian decimal separator. */
    public static function rating(float|int|null $value): string
    {
        return str_replace('.', '٫', self::digits(number_format((float) ($value ?? 0), 1)));
    }

    /** Jalali month names, 1-indexed. */
    private const JALALI_MONTHS = [
        1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر',
        5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان',
        9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند',
    ];

    /** Persian weekday names keyed by PHP's `w` format (0 = Sunday). */
    private const WEEKDAYS = [
        0 => 'یکشنبه', 1 => 'دوشنبه', 2 => 'سه‌شنبه', 3 => 'چهارشنبه',
        4 => 'پنجشنبه', 5 => 'جمعه', 6 => 'شنبه',
    ];

    /**
     * Convert a Gregorian date to the Jalali (Persian) calendar.
     *
     * Uses the arithmetic 33-year-cycle algorithm (the same family as the
     * well-known jalaali conversion): the Gregorian date is turned into a
     * Julian day number, then the Jalali year/month/day is derived from the
     * cycle breaks. Accurate for all practical shop dates.
     *
     * Short form:  «۱۴۰۵/۱۰/۰۸»
     * Long form:   «سه‌شنبه ۸ دی ۱۴۰۵»
     */
    public static function jalaliDate(DateTimeInterface|string|null $date = null, bool $long = false): string
    {
        $dt = match (true) {
            $date instanceof DateTimeInterface => DateTimeImmutable::createFromInterface($date),
            is_string($date) && $date !== '' => new DateTimeImmutable($date),
            default => new DateTimeImmutable('now'),
        };

        [$jy, $jm, $jd] = self::gregorianToJalali(
            (int) $dt->format('Y'),
            (int) $dt->format('n'),
            (int) $dt->format('j'),
        );

        if ($long) {
            return self::WEEKDAYS[(int) $dt->format('w')]
                . ' ' . self::digits($jd)
                . ' ' . self::JALALI_MONTHS[$jm]
                . ' ' . self::digits($jy);
        }

        return self::digits(sprintf('%04d/%02d/%02d', $jy, $jm, $jd));
    }

    /** @return array{0:int,1:int,2:int} Jalali [year, month, day]. */
    private static function gregorianToJalali(int $gy, int $gm, int $gd): array
    {
        // Julian day number of the Gregorian date.
        $jdn = self::gregorianToJdn($gy, $gm, $gd);

        // Estimate the Jalali year, then refine against Farvardin 1.
        $jy = $gy - 621;
        [$marchDay, $leap] = self::jalaliYearInfo($jy);
        $farvardin1 = self::gregorianToJdn($gy, 3, $marchDay);

        if ($jdn < $farvardin1) {
            $jy--;
            [$marchDay, $leap] = self::jalaliYearInfo($jy);
            $farvardin1 = self::gregorianToJdn($gy - 1, 3, $marchDay);
        }

        $dayOfYear = $jdn - $farvardin1; // 0-based
        if ($dayOfYear < 186) {
            // First six months have 31 days.
            return [$jy, 1 + intdiv($dayOfYear, 31), 1 + ($dayOfYear % 31)];
        }

        $dayOfYear -= 186;
        // Months 7–11 have 30 days; Esfand has 29 (30 in leap years).
        return [$jy, 7 + intdiv($dayOfYear, 30), 1 + ($dayOfYear % 30)];
    }

    /**
     * For a Jalali year, return [day of March on which Farvardin 1 falls in
     * the corresponding Gregorian year (jy + 621), whether jy is a leap year].
     *
     * @return array{0:int,1:bool}
     */
    private static function jalaliYearInfo(int $jy): array
    {
        // Break years of the 33-year cycles (jalaali algorithm).
        $breaks = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210,
            1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];

        $gy = $jy + 621;
        $leapJ = -14;
        $jp = $breaks[0];
        $jump = 0;

        foreach (array_slice($breaks, 1) as $jm) {
            $jump = $jm - $jp;
            if ($jy < $jm) {
                break;
            }
            $leapJ += intdiv($jump, 33) * 8 + intdiv($jump % 33, 4);
            $jp = $jm;
        }

        $n = $jy - $jp;
        $leapJ += intdiv($n, 33) * 8 + intdiv(($n % 33) + 3, 4);
        if ($jump % 33 === 4 && $jump - $n === 4) {
            $leapJ++;
        }

        // Gregorian leap days up to the same point.
        $leapG = intdiv($gy, 4) - intdiv((intdiv($gy, 100) + 1) * 3, 4) - 150;

        $march = 20 + $leapJ - $leapG;

        // Leap status of $jy itself.
        if ($jump - $n < 6) {
            $n = $n - $jump + intdiv($jump + 4, 33) * 33;
        }
        $leap = ((($n + 1) % 33) - 1) % 4 === 0;

        return [$march, $leap];
    }

    /** Julian day number for a Gregorian date. */
    private static function gregorianToJdn(int $gy, int $gm, int $gd): int
    {
        $a = intdiv(14 - $gm, 12);
        $y = $gy + 4800 - $a;
        $m = $gm + 12 * $a - 3;

        return $gd + intdiv(153 * $m + 2, 5) + 365 * $y
            + intdiv($y, 4) - intdiv($y, 100) + intdiv($y, 400) - 32045;
    }
}
