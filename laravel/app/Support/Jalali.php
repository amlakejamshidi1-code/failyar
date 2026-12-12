<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * تبدیل تاریخ میلادی (UTC) به شمسی برای نمایش.
 *
 * تبدیل فقط در لایهٔ نمایش انجام می‌شود؛ داده ذخیره‌شده میلادی/UTC است.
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
