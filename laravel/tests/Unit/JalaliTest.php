<?php

namespace Tests\Unit;

use App\Support\Jalali;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JalaliTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function knownDates(): array
    {
        return [
            'نوروز ۱۴۰۳' => ['2024-03-20', '۱ فروردین ۱۴۰۳'],
            'آخرین روز ۱۴۰۳' => ['2025-03-20', '۳۰ اسفند ۱۴۰۳'],
            'نوروز ۱۴۰۴' => ['2025-03-21', '۱ فروردین ۱۴۰۴'],
            'نوروز ۱۴۰۵' => ['2026-03-21', '۱ فروردین ۱۴۰۵'],
            'دهم دسامبر ۲۰۲۶' => ['2026-12-10', '۱۹ آذر ۱۴۰۵'],
        ];
    }

    #[DataProvider('knownDates')]
    public function test_it_converts_known_gregorian_dates(string $gregorian, string $expected): void
    {
        $date = CarbonImmutable::parse($gregorian, 'UTC');

        $this->assertSame($expected, Jalali::date($date));
    }

    public function test_it_converts_time_to_tehran_timezone(): void
    {
        $date = CarbonImmutable::parse('2026-12-10 20:30:00', 'UTC');

        $this->assertSame('۲۰ آذر ۱۴۰۵، ۰۰:۰۰', Jalali::dateTime($date));
    }

    public function test_it_handles_missing_dates(): void
    {
        $this->assertSame('—', Jalali::date(null));
        $this->assertSame('—', Jalali::dateTime(null));
    }
}
