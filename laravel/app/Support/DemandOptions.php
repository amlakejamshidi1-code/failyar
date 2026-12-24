<?php

namespace App\Support;

use App\Models\Demand;
use App\Models\Property;

/**
 * برچسب‌ها، خلاصه‌سازی و بازه‌های آمادهٔ ماژول تقاضاها.
 */
final class DemandOptions
{
    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        Demand::STATUS_ACTIVE => 'فعال',
        Demand::STATUS_CLOSED => 'بسته‌شده',
    ];

    /**
     * دلیل‌های ثابت بستن تقاضا (تصمیم ۵۹). کلید در `demands.close_reason` ذخیره می‌شود.
     *
     * @var array<string, string>
     */
    public const CLOSE_REASONS = [
        'sold' => 'ملک پیدا شد و معامله انجام شد',
        'rented' => 'ملک پیدا شد و رهن/اجاره انجام شد',
        'cancelled' => 'مشتری منصرف شد',
        'expired' => 'مهلت تقاضا گذشت',
        'duplicate' => 'تقاضای تکراری',
        'other' => 'سایر',
    ];

    /**
     * کلید گزینه‌ای که توضیح متنی را اجباری می‌کند.
     */
    public const CLOSE_REASON_OTHER = 'other';

    /**
     * بازه‌های آمادهٔ صفحهٔ تطبیق (تومان).
     *
     * @var array<string, string>
     */
    public const PRICE_RANGES = [
        '' => 'همه قیمت‌ها',
        'upto-5' => 'تا ۵ میلیارد',
        '5-15' => '۵ تا ۱۵ میلیارد',
        '15-50' => '۱۵ تا ۵۰ میلیارد',
        '50-plus' => 'بیش از ۵۰ میلیارد',
    ];

    /**
     * بازه‌های آمادهٔ متراژ.
     *
     * @var array<string, string>
     */
    public const SIZE_RANGES = [
        '' => 'همه متراژها',
        'upto-80' => 'تا ۸۰ متر',
        '80-120' => '۸۰ تا ۱۲۰ متر',
        '120-200' => '۱۲۰ تا ۲۰۰ متر',
        '200-plus' => 'بیش از ۲۰۰ متر',
    ];

    /**
     * مرزهای عددی هر بازهٔ قیمت: [حداقل, حداکثر].
     *
     * @var array<string, array{0: ?int, 1: ?int}>
     */
    private const PRICE_BOUNDS = [
        'upto-5' => [null, 5_000_000_000],
        '5-15' => [5_000_000_000, 15_000_000_000],
        '15-50' => [15_000_000_000, 50_000_000_000],
        '50-plus' => [50_000_000_000, null],
    ];

    /**
     * @var array<string, array{0: ?int, 1: ?int}>
     */
    private const SIZE_BOUNDS = [
        'upto-80' => [null, 80],
        '80-120' => [80, 120],
        '120-200' => [120, 200],
        '200-plus' => [200, null],
    ];

    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return self::STATUSES;
    }

    public static function statusLabel(?string $key): string
    {
        return self::STATUSES[$key ?? ''] ?? '—';
    }

    /**
     * @return array<string, string>
     */
    public static function closeReasons(): array
    {
        return self::CLOSE_REASONS;
    }

    /**
     * @return list<string>
     */
    public static function closeReasonKeys(): array
    {
        return array_keys(self::CLOSE_REASONS);
    }

    public static function closeReasonLabel(?string $key): string
    {
        return self::CLOSE_REASONS[$key ?? ''] ?? '—';
    }

    /**
     * برچسب ردیف بودجه: در فروش «قیمت»، در رهن «ودیعه».
     */
    public static function priceLabel(string $dealType): string
    {
        return $dealType === Property::DEAL_SALE ? 'قیمت' : 'ودیعه';
    }

    /**
     * خلاصهٔ بودجه یا ودیعه، مانند «۱۲ تا ۲۰ میلیارد».
     */
    public static function priceSummary(?int $min, ?int $max): string
    {
        if ($min === null && $max === null) {
            return '—';
        }

        if ($min !== null && $max !== null) {
            [$unit, $scale] = self::unit($min);
            [$maxUnit, $maxScale] = self::unit($max);

            // وقتی هر دو سر بازه یک واحد دارند، واحد فقط یک بار می‌آید:
            // «۳ تا ۶ میلیارد» به‌جای «۳ میلیارد تا ۶ میلیارد».
            if ($unit === $maxUnit) {
                $decimals = max(
                    self::decimals($min / $scale),
                    self::decimals($max / $maxScale)
                );

                return Digits::formatted($min / $scale, $decimals)
                    .' تا '
                    .Digits::formatted($max / $maxScale, $decimals)
                    .($unit === '' ? '' : ' '.$unit);
            }

            return self::compactAmount($min).' تا '.self::compactAmount($max);
        }

        return $min !== null
            ? 'از '.self::compactAmount($min)
            : 'تا '.self::compactAmount($max);
    }

    /**
     * خلاصهٔ اجارهٔ ماهانه، فقط برای تقاضای رهن.
     */
    public static function rentSummary(?int $min, ?int $max): string
    {
        return self::priceSummary($min, $max);
    }

    /**
     * خلاصهٔ متراژ، مانند «۸۰ تا ۱۲۰ متر» یا «حداقل ۱۵۰ متر».
     */
    public static function areaSummary(mixed $min, mixed $max): string
    {
        $minValue = $min === null ? null : (float) $min;
        $maxValue = $max === null ? null : (float) $max;

        if ($minValue === null && $maxValue === null) {
            return '—';
        }

        if ($minValue !== null && $maxValue !== null) {
            $decimals = max(self::decimals($minValue), self::decimals($maxValue));

            return Digits::formatted($minValue, $decimals)
                .' تا '
                .Digits::formatted($maxValue, $decimals).' متر';
        }

        return $minValue !== null
            ? 'حداقل '.Digits::formatted($minValue, self::decimals($minValue)).' متر'
            : 'حداکثر '.Digits::formatted($maxValue, self::decimals($maxValue)).' متر';
    }

    /**
     * خلاصهٔ یک‌خطی تقاضا برای کارت و صفحهٔ تطبیق.
     */
    public static function summaryLine(Demand $demand): string
    {
        $parts = [
            'بخش '.PropertyOptions::listingSectionLabel($demand->listing_section),
        ];

        if ($demand->area_name) {
            $parts[] = 'محدوده '.$demand->area_name;
        }

        $price = self::priceSummary($demand->min_price, $demand->max_price);

        if ($price !== '—') {
            $parts[] = self::priceLabel($demand->deal_type).' '.$price;
        }

        $rent = self::rentSummary($demand->min_rent, $demand->max_rent);

        if ($rent !== '—') {
            $parts[] = 'اجاره '.$rent;
        }

        $area = self::areaSummary($demand->min_area_sqm, $demand->max_area_sqm);

        if ($area !== '—') {
            $parts[] = $area;
        }

        return implode(' · ', $parts);
    }

    /**
     * مرزهای یک بازهٔ قیمت انتخابی؛ null یعنی بدون محدودیت.
     *
     * @return array{0: ?int, 1: ?int}|null
     */
    public static function priceBounds(string $key): ?array
    {
        return self::PRICE_BOUNDS[$key] ?? null;
    }

    /**
     * @return array{0: ?int, 1: ?int}|null
     */
    public static function sizeBounds(string $key): ?array
    {
        return self::SIZE_BOUNDS[$key] ?? null;
    }

    /**
     * نمایش کوتاه مبلغ برای کارت: میلیارد / میلیون تومان.
     */
    public static function compactAmount(int $amount): string
    {
        if ($amount >= 1_000_000_000) {
            return Digits::formatted($amount / 1_000_000_000, self::decimals($amount / 1_000_000_000)).' میلیارد';
        }

        if ($amount >= 1_000_000) {
            return Digits::formatted($amount / 1_000_000, self::decimals($amount / 1_000_000)).' میلیون';
        }

        return Digits::formatted($amount);
    }

    /**
     * واحد نمایش مبلغ: [برچسب, مقیاس].
     *
     * @return array{0: string, 1: int}
     */
    private static function unit(int $amount): array
    {
        if ($amount >= 1_000_000_000) {
            return ['میلیارد', 1_000_000_000];
        }

        if ($amount >= 1_000_000) {
            return ['میلیون', 1_000_000];
        }

        return ['', 1];
    }

    /**
     * رقم اعشار لازم: صفر اگر عدد صحیح است، یک رقم در غیر این صورت.
     */
    private static function decimals(float $value): int
    {
        return floor($value) == $value ? 0 : 1;
    }
}
