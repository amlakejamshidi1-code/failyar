<?php

namespace Tests\Unit;

use App\Support\Jalali;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class JalaliCalendarTest extends TestCase
{
    #[Test]
    public function it_round_trips_shamsi_and_gregorian_dates(): void
    {
        $this->assertSame([1405, 9, 21], Jalali::fromGregorian(2026, 12, 12));
        $this->assertSame([2026, 12, 12], Jalali::toGregorian(1405, 9, 21));
        $this->assertSame([1404, 1, 1], Jalali::fromGregorian(2025, 3, 21));
    }

    #[Test]
    public function it_knows_month_lengths(): void
    {
        foreach (range(1, 6) as $month) {
            $this->assertSame(31, Jalali::monthDays(1405, $month));
        }

        foreach (range(7, 11) as $month) {
            $this->assertSame(30, Jalali::monthDays(1405, $month));
        }

        $this->assertContains(Jalali::monthDays(1405, 12), [29, 30]);
    }

    #[Test]
    public function esfand_length_follows_the_leap_year(): void
    {
        $this->assertSame(366, Jalali::daysInYear(1403));
        $this->assertTrue(Jalali::isLeap(1403));
        $this->assertFalse(Jalali::isLeap(1404));
        $this->assertSame(30, Jalali::monthDays(1403, 12));
        $this->assertSame(29, Jalali::monthDays(1404, 12));
    }

    #[Test]
    public function the_month_grid_starts_on_saturday(): void
    {
        // ۱۴۰۵/۰۹/۰۱ یکشنبه است؛ پس شبکه با یک خانهٔ خالی شروع می‌شود.
        $this->assertSame(1, Jalali::firstWeekday(1405, 9));

        $grid = Jalali::monthGrid(1405, 9);

        $this->assertCount(35, $grid);
        $this->assertNull($grid[0]);
        $this->assertSame(1, $grid[1]);
        $this->assertSame(30, $grid[30]);
        $this->assertSame(0, count($grid) % 7);
    }

    #[Test]
    public function shifting_months_crosses_the_year_boundary(): void
    {
        $this->assertSame([1405, 2], Jalali::shiftMonth(1405, 1, 1));
        $this->assertSame([1405, 12], Jalali::shiftMonth(1406, 1, -1));
        $this->assertSame([1406, 1], Jalali::shiftMonth(1405, 12, 1));
        $this->assertSame([1404, 12], Jalali::shiftMonth(1405, 1, -1));
    }

    #[Test]
    public function it_parses_only_valid_shamsi_dates(): void
    {
        $this->assertSame([1405, 9, 21], Jalali::parseDate('۱۴۰۵/۰۹/۲۱'));
        $this->assertSame([1405, 9, 21], Jalali::parseDate('1405-09-21'));
        $this->assertNull(Jalali::parseDate('1405/13/01'));
        $this->assertNull(Jalali::parseDate('1405/09/31'));
        $this->assertNull(Jalali::parseDate('abc'));
    }

    #[Test]
    public function it_converts_a_shamsi_date_and_time_to_utc(): void
    {
        $utc = Jalali::toUtc('۱۴۰۵/۰۹/۲۱', '۰۹:۳۰');

        $this->assertNotNull($utc);
        $this->assertSame('2026-12-12T06:00:00+00:00', $utc->toIso8601String());
        $this->assertNull(Jalali::toUtc('۱۴۰۵/۰۹/۲۱', '۲۵:۰۰'));
    }

    #[Test]
    public function it_parses_the_month_query_parameter(): void
    {
        $this->assertSame([1405, 9], Jalali::parseMonthParam('۱۴۰۵-۰۹'));
        $this->assertNull(Jalali::parseMonthParam('۱۴۰۵-۱۳'));
        $this->assertNull(Jalali::parseMonthParam(null));
    }
}
