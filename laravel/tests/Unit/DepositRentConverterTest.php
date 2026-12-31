<?php

namespace Tests\Unit;

use App\Support\DepositRentConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * محاسبهٔ اجارهٔ معادل (تصمیم ۶۴): نرخ پیش‌فرض ۳٪ ماهانه و گردکردن
 * half-up به نزدیک‌ترین ۱٬۰۰۰ تومان.
 */
class DepositRentConverterTest extends TestCase
{
    public static function depositProvider(): array
    {
        return [
            'صفر' => [0, 0],
            'یک میلیون' => [1_000_000, 30_000],
            'صد میلیون' => [100_000_000, 3_000_000],
            'یک میلیارد' => [1_000_000_000, 30_000_000],
            'چهارصد و پنجاه میلیون' => [450_000_000, 13_500_000],
            'زیر نیم واحد' => [1_000, 0],
            'دقیقاً نیم واحد' => [50_000, 2_000], // 1_500 تومان → half-up به 2_000
            'کمی بالای نیم واحد' => [51_000, 2_000],
            'کمی زیر نیم واحد' => [48_000, 1_000],
            'ودیعهٔ منفی' => [-1_000_000, 0],
        ];
    }

    #[DataProvider('depositProvider')]
    public function test_default_rate_and_half_up_rounding(int $deposit, int $expected): void
    {
        $this->assertSame($expected, DepositRentConverter::calculate($deposit));
    }

    public function test_custom_rate_is_applied(): void
    {
        // 100 میلیون با نرخ ۵٪ = ۵٬۰۰۰٬۰۰۰ تومان
        $this->assertSame(5_000_000, DepositRentConverter::calculate(100_000_000, 5.0));
    }

    public function test_zero_or_negative_rate_returns_zero(): void
    {
        $this->assertSame(0, DepositRentConverter::calculate(100_000_000, 0.0));
        $this->assertSame(0, DepositRentConverter::calculate(100_000_000, -2.0));
    }

    public function test_from_property_adds_monthly_rent(): void
    {
        // 100 میلیون ودیعه (۳٪ = ۳٬۰۰۰٬۰۰۰) + ۲٬۰۰۰٬۰۰۰ اجاره = ۵٬۰۰۰٬۰۰۰
        $this->assertSame(5_000_000, DepositRentConverter::fromProperty(100_000_000, 2_000_000));
    }

    public function test_from_property_handles_null_deposit(): void
    {
        $this->assertSame(2_000_000, DepositRentConverter::fromProperty(null, 2_000_000));
        $this->assertSame(3_000_000, DepositRentConverter::fromProperty(100_000_000, null));
        $this->assertSame(0, DepositRentConverter::fromProperty(null, null));
    }

    public function test_from_property_rounds_total_to_nearest_thousand(): void
    {
        // ۳۳۳٬۰۰۰ ودیعه با ۳٪ = ۹٬۹۹۰ → ۱۰٬۰۰۰ و ۱٬۴۰۰ اجاره → جمع ۱۱٬۴۰۰ → ۱۱٬۰۰۰
        $this->assertSame(11_000, DepositRentConverter::fromProperty(333_000, 1_400));
    }
}
