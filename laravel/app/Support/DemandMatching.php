<?php

namespace App\Support;

use App\Models\Demand;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * تطبیق ساده: مقایسهٔ تقاضا با ملک و طبقه‌بندی به سه وضعیت.
 *
 * وضعیت هیچ‌جا ذخیره نمی‌شود؛ هر بار از دادهٔ فعلی محاسبه می‌شود تا با تغییر
 * قیمت یا متراژ کهنه نشود.
 */
final class DemandMatching
{
    public const MATCH = 'match';

    public const UNKNOWN = 'unknown';

    public const MISMATCH = 'mismatch';

    /**
     * @var array<string, string>
     */
    public const LABELS = [
        self::MATCH => 'مطابق',
        self::UNKNOWN => 'نامشخص',
        self::MISMATCH => 'ناسازگار',
    ];

    /**
     * ترتیب نمایش: مطابق، نامشخص، ناسازگار.
     *
     * @var array<string, int>
     */
    public const SORT_ORDER = [
        self::MATCH => 0,
        self::UNKNOWN => 1,
        self::MISMATCH => 2,
    ];

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? '—';
    }

    /**
     * ملک‌های کاندید: همان آژانس، همان بخش و همان نوع معامله، قابل مشاهده برای کاربر.
     *
     * @return Builder<Property>
     */
    public static function candidatesQuery(Demand $demand, User $user): Builder
    {
        return Property::query()
            ->visibleTo($user)
            ->where('listing_section', $demand->listing_section)
            ->where('deal_type', $demand->deal_type);
    }

    /**
     * طبقه‌بندی یک ملک نسبت به یک تقاضا.
     *
     * @return array{status: string, reason: string}
     */
    public static function classify(Demand $demand, Property $property): array
    {
        $isSale = $demand->deal_type === Property::DEAL_SALE;
        $priceWord = $isSale ? 'قیمت' : 'ودیعه';
        $price = $isSale ? $property->sale_price : $property->deposit_amount;

        $higher = [];
        $lower = [];
        $missing = [];
        $checked = [];

        $priceChecked = self::hasRange($demand->min_price, $demand->max_price);

        if ($priceChecked) {
            $checked[] = $priceWord;

            if ($price === null) {
                $missing[] = $priceWord;
            } elseif (self::outOfRange((int) $price, $demand->min_price, $demand->max_price)) {
                if (self::direction((int) $price, $demand->min_price, $demand->max_price) === 'high') {
                    $higher[] = $priceWord;
                } else {
                    $lower[] = $priceWord;
                }
            }
        }

        if (! $isSale && self::hasRange($demand->min_rent, $demand->max_rent)) {
            $checked[] = 'اجارهٔ ماهانه';

            if ($property->monthly_rent === null) {
                $missing[] = 'اجارهٔ ماهانه';
            } elseif (self::outOfRange((int) $property->monthly_rent, $demand->min_rent, $demand->max_rent)) {
                if (self::direction((int) $property->monthly_rent, $demand->min_rent, $demand->max_rent) === 'high') {
                    $higher[] = 'اجارهٔ ماهانه';
                } else {
                    $lower[] = 'اجارهٔ ماهانه';
                }
            }
        }

        if (self::hasRange($demand->min_area_sqm, $demand->max_area_sqm)) {
            $checked[] = 'متراژ';

            if ($property->area_sqm === null) {
                $missing[] = 'متراژ';
            } else {
                $area = (float) $property->area_sqm;
                $min = $demand->min_area_sqm === null ? null : (float) $demand->min_area_sqm;
                $max = $demand->max_area_sqm === null ? null : (float) $demand->max_area_sqm;

                if (self::outOfRange($area, $min, $max)) {
                    if (self::direction($area, $min, $max) === 'high') {
                        $higher[] = 'متراژ';
                    } else {
                        $lower[] = 'متراژ';
                    }
                }
            }
        }

        // ناسازگاری قطعی بر دادهٔ نامشخص مقدم است.
        if ($higher !== [] || $lower !== []) {
            $phrases = [];

            if ($higher !== []) {
                $phrases[] = implode(' و ', $higher).' بالاتر از درخواست';
            }

            if ($lower !== []) {
                $phrases[] = implode(' و ', $lower).' پایین‌تر از درخواست';
            }

            return ['status' => self::MISMATCH, 'reason' => implode('، ', $phrases)];
        }

        if ($missing !== []) {
            return [
                'status' => self::UNKNOWN,
                'reason' => implode(' و ', $missing).' ثبت‌نشده — نیازمند بررسی',
            ];
        }

        if ($checked === []) {
            return [
                'status' => self::UNKNOWN,
                'reason' => 'بازه‌ای در تقاضا تعیین نشده — بررسی دستی',
            ];
        }

        return [
            'status' => self::MATCH,
            'reason' => implode(' و ', $checked).' در بازهٔ درخواست',
        ];
    }

    /**
     * آمار سه‌گانهٔ یک تقاضا روی مجموعه‌ای از ملک‌ها.
     *
     * @param  Collection<int, Property>  $properties
     * @return array{match: int, unknown: int, mismatch: int, total: int}
     */
    public static function counts(Demand $demand, Collection $properties): array
    {
        $counts = [self::MATCH => 0, self::UNKNOWN => 0, self::MISMATCH => 0];

        foreach ($properties as $property) {
            $counts[self::classify($demand, $property)['status']]++;
        }

        return $counts + ['total' => $properties->count()];
    }

    /**
     * شمارش برای چند تقاضا با یک کوئری به‌ازای هر گروه (بخش + نوع معامله).
     *
     * @param  Collection<int, Demand>  $demands
     * @return array<int, array{match: int, unknown: int, mismatch: int, total: int}>
     */
    public static function summarize(Collection $demands, User $user): array
    {
        $byGroup = [];

        foreach ($demands->groupBy(fn (Demand $demand): string => $demand->listing_section.'|'.$demand->deal_type) as $key => $group) {
            [$section, $dealType] = explode('|', (string) $key);

            $byGroup[$key] = Property::query()
                ->visibleTo($user)
                ->active()
                ->where('listing_section', $section)
                ->where('deal_type', $dealType)
                ->get();
        }

        $summary = [];

        foreach ($demands as $demand) {
            $properties = $byGroup[$demand->listing_section.'|'.$demand->deal_type] ?? collect();
            $summary[(int) $demand->id] = self::counts($demand, $properties);
        }

        return $summary;
    }

    private static function hasRange(mixed $min, mixed $max): bool
    {
        return $min !== null || $max !== null;
    }

    private static function outOfRange(int|float $value, int|float|null $min, int|float|null $max): bool
    {
        if ($min !== null && $value < $min) {
            return true;
        }

        return $max !== null && $value > $max;
    }

    private static function direction(int|float $value, int|float|null $min, int|float|null $max): string
    {
        if ($min !== null && $value < $min) {
            return 'low';
        }

        return 'high';
    }
}
