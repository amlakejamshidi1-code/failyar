<?php

namespace App\Support;

use App\Models\Demand;
use App\Models\DemandPropertyMatch;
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

    /**
     * پنجرهٔ نشان «ملک تازه»: ملکی که در این تعداد روز گذشته و بعد از ثبت
     * تقاضا اضافه شده است. یک ثابت نام‌دار تا تغییرش یک‌جا انجام شود.
     */
    public const FRESH_DAYS = 7;

    /**
     * وزن ابعاد در امتیاز ۰ تا ۱۰۰ (TASK-019).
     *
     * فروش: قیمت ۶۰، متراژ ۴۰. رهن و اجاره: ودیعه ۳۵، اجارهٔ ماهانه ۳۵، متراژ ۴۰.
     * وزن‌ها بر مجموع وزن ابعادِ تعیین‌شده در تقاضا نرمال می‌شوند، پس تقاضایی
     * که فقط بودجه دارد هم می‌تواند ۱۰۰ بگیرد.
     *
     * @var array<string, array<string, int>>
     */
    private const WEIGHTS = [
        Property::DEAL_SALE => ['price' => 60, 'area' => 40],
        Property::DEAL_RENT => ['deposit' => 35, 'rent' => 35, 'area' => 40],
    ];

    /** ضریب بُعدی که مقدارش در ملک ثبت نشده است (۳۰٪ وزن). */
    private const MISSING_FACTOR = 0.3;

    /** دامنهٔ جهت‌داری مبلغ: ۱ در کف بازه تا ۰٫۷ در سقف. */
    private const PRICE_SPREAD = 0.3;

    /** امتیاز تقاضایی که هیچ بازه‌ای ندارد. */
    private const NO_RANGE_SCORE = 25;

    /**
     * باندهای امتیاز، تا امتیاز هرگز با وضعیت سه‌وضعیتی در تناقض نباشد:
     * ناسازگار < ۲۵ (بدون بازه) ≤ نامشخص < ۷۰ ≤ مطابق.
     */
    private const MISMATCH_MAX = 24;

    private const UNKNOWN_MIN = 25;

    private const UNKNOWN_MAX = 69;

    private const MATCH_MIN = 70;

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? '—';
    }

    /**
     * وضعیت، دلیل و امتیاز یک جفت (تقاضا، ملک) در یک فراخوانی.
     *
     * @return array{status: string, reason: string, score: int}
     */
    public static function evaluate(Demand $demand, Property $property): array
    {
        $classification = self::classify($demand, $property);

        return [
            'status' => $classification['status'],
            'reason' => $classification['reason'],
            'score' => self::scoreFor($demand, $property, $classification['status']),
        ];
    }

    /**
     * امتیاز تطبیق یک جفت (تقاضا، ملک) از ۰ تا ۱۰۰.
     */
    public static function score(Demand $demand, Property $property): int
    {
        return self::evaluate($demand, $property)['score'];
    }

    /**
     * آیا این ملک برای این تقاضا «تازه» است؟
     *
     * سه شرط هم‌زمان: ملک بعد از تقاضا ثبت شده باشد، در پنجرهٔ FRESH_DAYS
     * گذشته باشد، و هنوز به تقاضا متصل نشده باشد.
     */
    public static function isFresh(Demand $demand, Property $property, bool $connected = false): bool
    {
        if ($connected) {
            return false;
        }

        $demandAt = $demand->created_at;
        $propertyAt = $property->created_at;

        if ($demandAt === null || $propertyAt === null) {
            return false;
        }

        if ($propertyAt->lessThanOrEqualTo($demandAt)) {
            return false;
        }

        return $propertyAt->greaterThanOrEqualTo(now()->subDays(self::FRESH_DAYS));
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
     * آمار سه‌گانهٔ یک تقاضا روی مجموعه‌ای از ملک‌ها، به‌همراه شمار «ملک تازه».
     *
     * @param  Collection<int, Property>  $properties
     * @param  list<int>  $connectedIds  شناسهٔ ملک‌هایی که قبلاً به این تقاضا متصل شده‌اند.
     * @return array{match: int, unknown: int, mismatch: int, total: int, fresh: int}
     */
    public static function counts(Demand $demand, Collection $properties, array $connectedIds = []): array
    {
        $counts = [self::MATCH => 0, self::UNKNOWN => 0, self::MISMATCH => 0, 'fresh' => 0];

        foreach ($properties as $property) {
            $counts[self::classify($demand, $property)['status']]++;

            if (self::isFresh($demand, $property, in_array((int) $property->id, $connectedIds, true))) {
                $counts['fresh']++;
            }
        }

        return $counts + ['total' => $properties->count()];
    }

    /**
     * شمارش برای چند تقاضا با یک کوئری به‌ازای هر گروه (بخش + نوع معامله).
     *
     * @param  Collection<int, Demand>  $demands
     * @return array<int, array{match: int, unknown: int, mismatch: int, total: int, fresh: int}>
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

        $connected = self::connectedPropertyIds($demands);

        $summary = [];

        foreach ($demands as $demand) {
            $properties = $byGroup[$demand->listing_section.'|'.$demand->deal_type] ?? collect();
            $summary[(int) $demand->id] = self::counts(
                $demand,
                $properties,
                $connected[(int) $demand->id] ?? []
            );
        }

        return $summary;
    }

    /**
     * ملک‌های متصل به هر تقاضا، در یک کوئری.
     *
     * @param  Collection<int, Demand>  $demands
     * @return array<int, list<int>>
     */
    private static function connectedPropertyIds(Collection $demands): array
    {
        $ids = $demands->map(static fn (Demand $demand): int => (int) $demand->id)->all();

        if ($ids === []) {
            return [];
        }

        $map = [];

        foreach (DemandPropertyMatch::query()->whereIn('demand_id', $ids)->get(['demand_id', 'property_id']) as $match) {
            $map[(int) $match->demand_id][] = (int) $match->property_id;
        }

        return $map;
    }

    /**
     * امتیاز خام بر اساس وزن‌های هر بُعد، سپس محدودشده به باند وضعیت.
     */
    private static function scoreFor(Demand $demand, Property $property, string $status): int
    {
        $raw = self::rawScore($demand, $property);

        if ($raw === null) {
            // تقاضا هیچ بازه‌ای ندارد؛ ارزیابی دستی لازم است.
            return self::NO_RANGE_SCORE;
        }

        return match ($status) {
            self::MATCH => self::clamp($raw, self::MATCH_MIN, 100),
            self::UNKNOWN => self::clamp($raw, self::UNKNOWN_MIN, self::UNKNOWN_MAX),
            default => self::clamp($raw, 0, self::MISMATCH_MAX),
        };
    }

    /**
     * میانگین وزنی ضریب هر بُعد؛ null اگر تقاضا هیچ بازه‌ای نداشته باشد.
     */
    private static function rawScore(Demand $demand, Property $property): ?float
    {
        $isSale = $demand->deal_type === Property::DEAL_SALE;
        $weights = self::WEIGHTS[$isSale ? Property::DEAL_SALE : Property::DEAL_RENT];

        $sum = 0.0;
        $total = 0;

        // بودجه (در فروش) یا ودیعه (در رهن).
        if (self::hasRange($demand->min_price, $demand->max_price)) {
            $total += $weights['price'] ?? $weights['deposit'];
            $sum += ($weights['price'] ?? $weights['deposit']) * self::moneyFactor(
                $isSale ? $property->sale_price : $property->deposit_amount,
                $demand->min_price,
                $demand->max_price
            );
        }

        if (! $isSale && self::hasRange($demand->min_rent, $demand->max_rent)) {
            $total += $weights['rent'];
            $sum += $weights['rent'] * self::moneyFactor(
                $property->monthly_rent,
                $demand->min_rent,
                $demand->max_rent
            );
        }

        if (self::hasRange($demand->min_area_sqm, $demand->max_area_sqm)) {
            $total += $weights['area'];
            $sum += $weights['area'] * self::areaFactor(
                $property->area_sqm,
                $demand->min_area_sqm,
                $demand->max_area_sqm
            );
        }

        return $total === 0 ? null : $sum / $total;
    }

    /**
     * ضریب یک بُعد پولی: داخل بازه ۱ در کف تا ۰٫۷ در سقف، ثبت‌نشده ۰٫۳، خارج ۰.
     *
     * ارزان‌تر بودن نسبت به سقف بودجه برای خریدار/مستأجر مزیت است، پس هرچه
     * مبلغ به کف بازه نزدیک‌تر باشد ضریب بالاتر است. وقتی تقاضا فقط کف دارد
     * (سقفی تعریف نشده) جهت‌داری معنایی ندارد و ضریب کامل است.
     */
    private static function moneyFactor(?int $value, mixed $min, mixed $max): float
    {
        if ($value === null) {
            return self::MISSING_FACTOR;
        }

        $minValue = $min === null ? null : (int) $min;
        $maxValue = $max === null ? null : (int) $max;

        if (self::outOfRange($value, $minValue, $maxValue)) {
            return 0.0;
        }

        if ($maxValue === null) {
            return 1.0;
        }

        $floor = $minValue ?? 0;
        $span = $maxValue - $floor;

        if ($span <= 0) {
            return 1.0;
        }

        $ratio = ($value - $floor) / $span;
        $ratio = max(0.0, min(1.0, $ratio));

        return 1.0 - self::PRICE_SPREAD * $ratio;
    }

    /**
     * ضریب متراژ: داخل بازه ۱، ثبت‌نشده ۰٫۳، خارج ۰. متراژ جهت‌دار نیست.
     */
    private static function areaFactor(mixed $value, mixed $min, mixed $max): float
    {
        if ($value === null) {
            return self::MISSING_FACTOR;
        }

        $area = (float) $value;
        $minValue = $min === null ? null : (float) $min;
        $maxValue = $max === null ? null : (float) $max;

        return self::outOfRange($area, $minValue, $maxValue) ? 0.0 : 1.0;
    }

    private static function clamp(float $value, int $min, int $max): int
    {
        return max($min, min($max, (int) round($value * 100)));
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
