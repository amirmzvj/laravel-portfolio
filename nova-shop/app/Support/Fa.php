<?php

namespace App\Support;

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
}
