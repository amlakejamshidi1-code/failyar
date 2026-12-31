<?php

namespace App\Support;

/**
 * محاسبهٔ اجارهٔ معادل (تخمینی) از روی ودیعه (تصمیم ۶۴).
 *
 * نرخ پیش‌فرض ۳٪ ماهانه است: هر ۱٬۰۰۰٬۰۰۰ تومان ودیعه = ۳۰٬۰۰۰ تومان اجاره.
 * گردکردن به نزدیک‌ترین ۱٬۰۰۰ تومان با round half up.
 */
class DepositRentConverter
{
    /** نرخ پیش‌فرض تبدیل (درصد ماهانه). */
    public const DEFAULT_RATE = 3.00;

    /** واحد گردکردن (تومان). */
    public const ROUNDING_UNIT = 1000;

    /**
     * اجارهٔ معادل از ودیعه: (ودیعه × نرخ / ۱۰۰) گردشده half-up به نزدیک‌ترین ۱٬۰۰۰ تومان.
     *
     * @param  int  $deposit  مبلغ ودیعه به تومان
     * @param  float|null  $rate  نرخ درصدی ماهانه (پیش‌فرض ۳٪)
     * @return int اجارهٔ معادل ماهانه به تومان
     */
    public static function calculate(int $deposit, ?float $rate = null): int
    {
        $rate = $rate ?? self::DEFAULT_RATE;

        if ($deposit <= 0 || $rate <= 0) {
            return 0;
        }

        // محاسبه با دقت کافی انجام و سپس گردکردن half-up به نزدیک‌ترین ۱٬۰۰۰.
        $raw = $deposit * $rate / 100;

        return (int) (round($raw / self::ROUNDING_UNIT, 0, PHP_ROUND_HALF_UP) * self::ROUNDING_UNIT);
    }

    /**
     * اجارهٔ معادل کامل: اجارهٔ ماهانهٔ ثبت‌شده + سهم ودیعه.
     *
     * @param  int  $deposit  مبلغ ودیعه به تومان
     * @param  int|null  $monthlyRent  اجارهٔ ماهانهٔ ثبت‌شده (اختیاری)
     * @param  float|null  $rate  نرخ درصدی ماهانه (پیش‌فرض ۳٪)
     */
    public static function fromProperty(?int $deposit, ?int $monthlyRent = null, ?float $rate = null): int
    {
        $total = ($deposit !== null ? self::calculate($deposit, $rate) : 0) + ($monthlyRent ?? 0);

        // اجارهٔ ماهانه هم در همان واحد ۱٬۰۰۰ تومان گرد شود تا حاصل روی مضرب ۱٬۰۰۰ بماند.
        return (int) (round($total / self::ROUNDING_UNIT, 0, PHP_ROUND_HALF_UP) * self::ROUNDING_UNIT);
    }
}
