<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * تبدیل تاریخ میلادی (UTC) به شمسی برای نمایش و برعکس برای ورودی.
 *
 * تبدیل فقط در لایهٔ نمایش/اعتبارسنجی انجام می‌شود؛ داده ذخیره‌شده میلادی/UTC است.
 */
final class Jalali
{
    /**
     * @var array<int, string>
     */
    private const MONTHS = [
        1 => 'فروردین',
        2 => 'اردیبهشت',
        3 => 'خرداد',
        4 => 'تیر',
        5 => 'مرداد',
        6 => 'شهریور',
        7 => 'مهر',
        8 => 'آبان',
        9 => 'آذر',
        10 => 'دی',
        11 => 'بهمن',
        12 => 'اسفند',
    ];

    /** نخستین روز هفته در نمایش تقویم: شنبه. */
    public const WEEK_START = 'شنبه';

    /** @var list<string> سرستون‌های تقویم، از شنبه تا جمعه. */
    public const WEEKDAYS = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    public static function fromGregorian(int $gy, int $gm, int $gd): array
    {
        $gDaysInMonth = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];

        $gy2 = $gm > 2 ? $gy + 1 : $gy;
        $days = 355666
            + (365 * $gy)
            + intdiv($gy2 + 3, 4)
            - intdiv($gy2 + 99, 100)
            + intdiv($gy2 + 399, 400)
            + $gd
            + $gDaysInMonth[$gm - 1];

        $jy = -1595 + (33 * intdiv($days, 12053));
        $days %= 12053;

        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        if ($days < 186) {
            $jm = 1 + intdiv($days, 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + intdiv($days - 186, 30);
            $jd = 1 + (($days - 186) % 30);
        }

        return [$jy, $jm, $jd];
    }

    /**
     * تبدیل شمسی به میلادی؛ قرینهٔ fromGregorian.
     *
     * @return array{0: int, 1: int, 2: int}
     */
    public static function toGregorian(int $jy, int $jm, int $jd): array
    {
        $jy += 1595;
        $days = -355668
            + (365 * $jy)
            + (intdiv($jy, 33) * 8)
            + intdiv(($jy % 33) + 3, 4)
            + $jd
            + ($jm < 7 ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186);

        $gy = 400 * intdiv($days, 146097);
        $days %= 146097;

        if ($days > 36524) {
            $gy += 100 * intdiv(--$days, 36524);
            $days %= 36524;

            if ($days >= 365) {
                $days++;
            }
        }

        $gy += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $gy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        $gd = $days + 1;

        $leap = ($gy % 4 === 0 && $gy % 100 !== 0) || $gy % 400 === 0;
        $monthDays = [0, 31, $leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];

        $gm = 0;

        while ($gm < 13 && $gd > $monthDays[$gm]) {
            $gd -= $monthDays[$gm];
            $gm++;
        }

        return [$gy, $gm, $gd];
    }

    /**
     * تعداد روزهای سال شمسی: ۳۶۵ یا ۳۶۶.
     */
    public static function daysInYear(int $jy): int
    {
        [$gy1, $gm1, $gd1] = self::toGregorian($jy, 1, 1);
        [$gy2, $gm2, $gd2] = self::toGregorian($jy + 1, 1, 1);

        $start = CarbonImmutable::create($gy1, $gm1, $gd1, 0, 0, 0, 'UTC');
        $next = CarbonImmutable::create($gy2, $gm2, $gd2, 0, 0, 0, 'UTC');

        return (int) $start->diffInDays($next);
    }

    public static function isLeap(int $jy): bool
    {
        return self::daysInYear($jy) === 366;
    }

    /**
     * طول ماه شمسی: ۳۱، ۳۰ یا ۲۹/۳۰ برای اسفند.
     */
    public static function monthDays(int $jy, int $jm): int
    {
        return match (true) {
            $jm <= 6 => 31,
            $jm <= 11 => 30,
            default => self::isLeap($jy) ? 30 : 29,
        };
    }

    /**
     * شاخص روز هفته برای نخستین روز ماه: شنبه = ۰ ... جمعه = ۶.
     */
    public static function firstWeekday(int $jy, int $jm): int
    {
        [$gy, $gm, $gd] = self::toGregorian($jy, $jm, 1);
        $date = CarbonImmutable::create($gy, $gm, $gd, 0, 0, 0, 'UTC');

        // Carbon: ۰ = یکشنبه ... ۶ = شنبه؛ با +۱ به هفتهٔ شنبه‌آغاز منتقل می‌شود.
        return ($date->dayOfWeek + 1) % 7;
    }

    /**
     * خانه‌های شبکهٔ ماه؛ null یعنی خانهٔ خالی قبل/بعد از روزهای ماه.
     *
     * @return list<int|null>
     */
    public static function monthGrid(int $jy, int $jm): array
    {
        $cells = array_fill(0, self::firstWeekday($jy, $jm), null);

        for ($day = 1; $day <= self::monthDays($jy, $jm); $day++) {
            $cells[] = $day;
        }

        while (count($cells) % 7 !== 0) {
            $cells[] = null;
        }

        return $cells;
    }

    /**
     * @return array{0: int, 1: int}
     */
    public static function currentMonth(): array
    {
        $now = CarbonImmutable::now('Asia/Tehran');

        [$jy, $jm] = self::fromGregorian(
            (int) $now->format('Y'),
            (int) $now->format('n'),
            (int) $now->format('j'),
        );

        return [$jy, $jm];
    }

    /**
     * @return array{0: int, 1: int}
     */
    public static function shiftMonth(int $jy, int $jm, int $delta): array
    {
        $total = ($jy * 12) + ($jm - 1) + $delta;

        return [intdiv($total, 12), ($total % 12) + 1];
    }

    /**
     * تجزیهٔ تاریخ شمسی متنی (۱۴۰۵/۰۹/۲۱). null یعنی نامعتبر.
     *
     * @return array{0: int, 1: int, 2: int}|null
     */
    public static function parseDate(?string $value): ?array
    {
        if ($value === null) {
            return null;
        }

        $value = str_replace(['-', '.'], '/', Digits::toLatin($value));

        if (! preg_match('/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/', $value, $matches)) {
            return null;
        }

        $jy = (int) $matches[1];
        $jm = (int) $matches[2];
        $jd = (int) $matches[3];

        if ($jy < 1200 || $jy > 1600 || $jm < 1 || $jm > 12) {
            return null;
        }

        if ($jd < 1 || $jd > self::monthDays($jy, $jm)) {
            return null;
        }

        return [$jy, $jm, $jd];
    }

    /**
     * تجزیهٔ پارامتر ماه مانند ۱۴۰۵-۰۹؛ null یعنی جاری.
     *
     * @return array{0: int, 1: int}|null
     */
    public static function parseMonthParam(?string $value): ?array
    {
        if ($value === null) {
            return null;
        }

        $value = str_replace('/', '-', Digits::toLatin($value));

        if (! preg_match('/^(\d{4})-(\d{1,2})$/', $value, $matches)) {
            return null;
        }

        $jy = (int) $matches[1];
        $jm = (int) $matches[2];

        if ($jy < 1200 || $jy > 1600 || $jm < 1 || $jm > 12) {
            return null;
        }

        return [$jy, $jm];
    }

    /**
     * تبدیل تاریخ و ساعت شمسی (به وقت تهران) به لحظهٔ UTC.
     */
    public static function toUtc(?string $date, ?string $time = null): ?CarbonImmutable
    {
        $parsed = self::parseDate($date);

        if ($parsed === null) {
            return null;
        }

        [$jy, $jm, $jd] = $parsed;

        $time = trim((string) ($time ?? ''));
        $time = Digits::toLatin($time === '' ? '09:00' : $time);

        if (! preg_match('/^(\d{1,2}):(\d{2})$/', $time, $matches)) {
            return null;
        }

        $hour = (int) $matches[1];
        $minute = (int) $matches[2];

        if ($hour > 23 || $minute > 59) {
            return null;
        }

        [$gy, $gm, $gd] = self::toGregorian($jy, $jm, $jd);

        return CarbonImmutable::create($gy, $gm, $gd, $hour, $minute, 0, 'Asia/Tehran')
            ->setTimezone('UTC');
    }

    /**
     * برچسب ماه و سال: «آذر ۱۴۰۵».
     */
    public static function monthLabel(int $jy, int $jm): string
    {
        return (self::MONTHS[$jm] ?? '').' '.Digits::toPersian($jy);
    }

    public static function date(?DateTimeInterface $value): string
    {
        if ($value === null) {
            return '—';
        }

        [$jy, $jm, $jd] = self::fromGregorian(
            (int) $value->format('Y'),
            (int) $value->format('n'),
            (int) $value->format('j'),
        );

        return Digits::toPersian($jd).' '.self::MONTHS[$jm].' '.Digits::toPersian($jy);
    }

    public static function dateTime(?DateTimeInterface $value): string
    {
        if ($value === null) {
            return '—';
        }

        $local = CarbonImmutable::instance($value)->setTimezone('Asia/Tehran');

        return self::date($local).'، '.Digits::toPersian($local->format('H:i'));
    }

    public static function monthName(int $month): string
    {
        return self::MONTHS[$month] ?? '';
    }
}
