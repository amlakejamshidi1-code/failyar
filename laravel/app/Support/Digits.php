<?php

namespace App\Support;

/**
 * نرمال‌سازی و نمایش ارقام فارسی/عربی.
 */
final class Digits
{
    /**
     * @var array<string, string>
     */
    private const TO_LATIN = [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ];

    /**
     * @var array<string, string>
     */
    private const TO_PERSIAN = [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
    ];

    /**
     * تبدیل ارقام فارسی و عربی به لاتین و حذف فاصله‌های ابتدا و انتها.
     */
    public static function toLatin(?string $value): string
    {
        return strtr(trim((string) $value), self::TO_LATIN);
    }

    /**
     * تبدیل ارقام لاتین به فارسی.
     */
    public static function toPersian(string|int $value): string
    {
        return strtr((string) $value, self::TO_PERSIAN);
    }

    /**
     * نرمال‌سازی مبلغ ورودی کاربر به رشتهٔ رقمی (بدون جداکننده).
     */
    public static function normalizeAmount(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = self::toLatin($value);
        $value = (string) preg_replace('/[٬،,\s]/u', '', $value);

        return $value === '' ? null : $value;
    }

    /**
     * نرمال‌سازی عدد اعشاری ورودی (متراژ) با پذیرش جداکننده‌ها.
     */
    public static function normalizeDecimal(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = self::toLatin($value);
        $value = str_replace(['٫', ','], ['.', ''], $value);
        $value = (string) preg_replace('/[٬،\s]/u', '', $value);

        return $value === '' ? null : $value;
    }

    /**
     * نمایش عدد با جداکنندهٔ هزارگان و ارقام فارسی.
     */
    public static function formatted(int|float|null $value, int $decimals = 0): string
    {
        if ($value === null) {
            return '—';
        }

        return self::toPersian(number_format((float) $value, $decimals, '.', ','));
    }
}
