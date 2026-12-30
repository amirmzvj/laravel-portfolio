<?php

namespace Tests\Unit;

use App\Support\Fa;
use PHPUnit\Framework\TestCase;

class FaTest extends TestCase
{
    public function test_jalali_date_conversion(): void
    {
        $this->assertSame('۱۴۰۳/۰۱/۰۱', Fa::jalaliDate('2024-03-20'));
        $this->assertSame('۱۴۰۳/۱۲/۳۰', Fa::jalaliDate('2025-03-20')); // leap year Esfand 30
        $this->assertSame('۱۴۰۴/۰۱/۰۱', Fa::jalaliDate('2025-03-21'));
        $this->assertSame('۱۴۰۵/۱۰/۰۸', Fa::jalaliDate('2026-12-29'));
        $this->assertSame('۱۳۵۷/۱۱/۲۲', Fa::jalaliDate('1979-02-11'));
        $this->assertSame('۱۳۷۸/۱۰/۱۱', Fa::jalaliDate('2000-01-01'));
    }

    public function test_jalali_date_long_form(): void
    {
        $this->assertSame('سه‌شنبه ۸ دی ۱۴۰۵', Fa::jalaliDate('2026-12-29', true));
        $this->assertSame('چهارشنبه ۱ فروردین ۱۴۰۳', Fa::jalaliDate('2024-03-20', true));
    }
}
