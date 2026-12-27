<?php

namespace App\Support;

/**
 * Demo discount coupons kept in the session.
 * NOVA10: 10% off any order. WELCOME15: 15% off orders of 2,000,000 Toman or more.
 */
class Coupon
{
    public const CODES = [
        'NOVA10' => ['percent' => 10, 'min_total' => 0, 'label' => '۱۰٪ تخفیف'],
        'WELCOME15' => ['percent' => 15, 'min_total' => 2_000_000, 'label' => '۱۵٪ تخفیف خرید بالای ۲ میلیون تومان'],
    ];

    public static function normalize(?string $code): string
    {
        return strtoupper(trim((string) $code));
    }

    public static function exists(string $code): bool
    {
        return isset(self::CODES[self::normalize($code)]);
    }

    public static function applied(): ?string
    {
        $code = session('coupon');

        return $code && self::exists($code) ? $code : null;
    }

    public static function apply(string $code): void
    {
        session(['coupon' => self::normalize($code)]);
    }

    public static function remove(): void
    {
        session()->forget('coupon');
    }

    /** Error message when the code cannot be used for this total, or null when it can. */
    public static function errorFor(string $code, int $total): ?string
    {
        $code = self::normalize($code);

        if (! self::exists($code)) {
            return 'کد تخفیف واردشده معتبر نیست.';
        }

        $min = self::CODES[$code]['min_total'];
        if ($total < $min) {
            return 'این کد برای خریدهای بالای ' . Fa::money($min) . ' فعال می‌شود؛ مبلغ سبد شما کمتر است.';
        }

        return null;
    }

    public static function discountFor(int $total): int
    {
        $code = self::applied();
        if (! $code || self::errorFor($code, $total) !== null) {
            return 0;
        }

        return (int) floor($total * self::CODES[$code]['percent'] / 100);
    }
}
