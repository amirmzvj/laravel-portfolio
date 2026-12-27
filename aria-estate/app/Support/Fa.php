<?php

namespace App\Support;

/**
 * Persian formatting helpers (digits, money, numbers).
 */
class Fa
{
    public static function digits($value): string
    {
        return strtr((string) $value, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ]);
    }

    public static function number($value): string
    {
        return self::digits(number_format((float) $value));
    }

    /** Full money label, e.g. «۶٬۸۰۰٬۰۰۰٬۰۰۰ تومان». */
    public static function money($value): string
    {
        return self::number($value) . ' تومان';
    }

    /** Compact money label for cards, e.g. «۶٫۸ میلیارد تومان». */
    public static function moneyShort($value): string
    {
        $value = (float) $value;
        if ($value >= 1_000_000_000) {
            $n = $value / 1_000_000_000;
            return self::trimDecimal($n) . ' میلیارد تومان';
        }
        if ($value >= 1_000_000) {
            $n = $value / 1_000_000;
            return self::trimDecimal($n) . ' میلیون تومان';
        }
        return self::money($value);
    }

    /** Convert a Gregorian date to Jalali [year, month, day]. */
    public static function jalali(\DateTimeInterface $date): array
    {
        $gy = (int) $date->format('Y');
        $gm = (int) $date->format('n');
        $gd = (int) $date->format('j');

        $gDays = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $jy = $gy <= 1600 ? 0 : 979;
        $gy -= $gy <= 1600 ? 621 : 1600;
        $gy2 = $gm > 2 ? $gy + 1 : $gy;
        $days = 365 * $gy + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100)
            + intdiv($gy2 + 399, 400) - 80 + $gd + $gDays[$gm - 1];
        $jy += 33 * intdiv($days, 12053);
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        $jm = $days < 186 ? 1 + intdiv($days, 31) : 7 + intdiv($days - 186, 30);
        $jd = 1 + ($days < 186 ? $days % 31 : ($days - 186) % 30);

        return [$jy, $jm, $jd];
    }

    public static function jalaliYear(\DateTimeInterface $date): int
    {
        return self::jalali($date)[0];
    }

    /** e.g. «پنجشنبه ۱۲ دی ۱۴۰۴» */
    public static function jalaliDate(\DateTimeInterface $date): string
    {
        $weekdays = ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه'];
        $months = ['', 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
            'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
        [$jy, $jm, $jd] = self::jalali($date);

        return $weekdays[(int) $date->format('w')] . ' '
            . self::digits($jd) . ' ' . $months[$jm] . ' ' . self::digits($jy);
    }

    private static function trimDecimal(float $n): string
    {
        $formatted = number_format($n, 2, '.', '');
        $formatted = rtrim(rtrim($formatted, '0'), '.');
        return self::digits(str_replace('.', '٫', $formatted));
    }
}
