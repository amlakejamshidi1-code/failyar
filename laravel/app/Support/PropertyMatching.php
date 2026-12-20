<?php

namespace App\Support;

use App\Models\Demand;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * تطبیق معکوس: از ملک به تقاضاهای فعال سازگار.
 *
 * همان موتور سه‌وضعیتی و امتیازدهی DemandMatching را صدا می‌زند تا نتیجهٔ هر
 * جفت (تقاضا، ملک) در دو جهت یکسان باشد؛ این کلاس فقط انتخاب نامزدها،
 * فیلترها و شمارش‌ها را برای جهت معکوس فراهم می‌کند.
 */
final class PropertyMatching
{
    /** سقف نامزدها پیش از صفحه‌بندی، هم‌الگوی نمای کلی تطبیق. */
    public const CANDIDATE_LIMIT = 200;

    /**
     * تقاضاهای کاندید: فعال، قابل مشاهده برای کاربر، همان بخش و همان نوع معامله.
     *
     * @return Builder<Demand>
     */
    public static function candidatesQuery(Property $property, User $user): Builder
    {
        return Demand::query()
            ->visibleTo($user)
            ->active()
            ->where('listing_section', $property->listing_section)
            ->where('deal_type', $property->deal_type);
    }

    /**
     * کارت‌های جهت معکوس: هر تقاضا با وضعیت، دلیل، امتیاز و نشان تازه.
     *
     * @param  Collection<int, Demand>  $demands
     * @param  list<int>  $connectedIds
     * @return list<array{demand: Demand, status: string, reason: string, score: int, connected: bool, fresh: bool}>
     */
    public static function cards(Property $property, Collection $demands, array $connectedIds): array
    {
        $cards = [];

        foreach ($demands as $demand) {
            $evaluation = DemandMatching::evaluate($demand, $property);
            $connected = in_array((int) $demand->id, $connectedIds, true);

            $cards[] = [
                'demand' => $demand,
                'status' => $evaluation['status'],
                'reason' => $evaluation['reason'],
                'score' => $evaluation['score'],
                'connected' => $connected,
                'fresh' => DemandMatching::isFresh($demand, $property, $connected),
            ];
        }

        return $cards;
    }

    /**
     * آمار یک ملک روی مجموعه‌ای از تقاضاها، با شمار «تقاضای دارای ملک تازه».
     *
     * @param  Collection<int, Demand>  $demands
     * @param  list<int>  $connectedIds
     * @return array{match: int, unknown: int, mismatch: int, total: int, fresh: int}
     */
    public static function counts(Property $property, Collection $demands, array $connectedIds): array
    {
        $counts = [DemandMatching::MATCH => 0, DemandMatching::UNKNOWN => 0, DemandMatching::MISMATCH => 0, 'fresh' => 0];

        foreach ($demands as $demand) {
            $counts[DemandMatching::classify($demand, $property)['status']]++;

            if (DemandMatching::isFresh($demand, $property, in_array((int) $demand->id, $connectedIds, true))) {
                $counts['fresh']++;
            }
        }

        return $counts + ['total' => $demands->count()];
    }

    /**
     * خلاصهٔ یک ملک برای کارت کناری صفحهٔ جزئیات: شمارش سه‌گانه و تازه.
     *
     * @return array{match: int, unknown: int, mismatch: int, total: int, fresh: int}
     */
    public static function summary(Property $property, User $user): array
    {
        $demands = self::candidatesQuery($property, $user)
            ->limit(self::CANDIDATE_LIMIT)
            ->get();

        $connectedIds = $property->matches()
            ->pluck('demand_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        return self::counts($property, $demands, $connectedIds);
    }

    /**
     * فیلتر محدوده: تقاضا اگر نام محدودهٔ آن شامل عبارت باشد می‌ماند.
     */
    public static function passesArea(Demand $demand, string $area): bool
    {
        if ($area === '') {
            return true;
        }

        return mb_stripos((string) $demand->area_name, $area) !== false;
    }

    /**
     * فیلتر بازهٔ مبلغ: تقاضایی که بازهٔ بودجه/ودیعه‌اش با بازهٔ انتخابی هم‌پوشانی
     * دارد می‌ماند؛ تقاضای بدون بازه (نامشخص) حذف نمی‌شود.
     *
     * @param  array{0: ?int, 1: ?int}|null  $bounds
     */
    public static function passesPrice(Demand $demand, ?array $bounds): bool
    {
        return $bounds === null || self::overlaps($demand->min_price, $demand->max_price, $bounds[0], $bounds[1]);
    }

    /**
     * فیلتر بازهٔ متراژ با همان قاعدهٔ هم‌پوشانی.
     *
     * @param  array{0: ?int, 1: ?int}|null  $bounds
     */
    public static function passesSize(Demand $demand, ?array $bounds): bool
    {
        return $bounds === null || self::overlaps($demand->min_area_sqm, $demand->max_area_sqm, $bounds[0], $bounds[1]);
    }

    /**
     * هم‌پوشانی دو بازه؛ بازهٔ بدون کران (null) با هر چیزی هم‌پوشانی دارد.
     */
    private static function overlaps(mixed $min, mixed $max, int|float|null $boundMin, int|float|null $boundMax): bool
    {
        if ($min === null && $max === null) {
            return true;
        }

        $low = $min === null ? null : (float) $min;
        $high = $max === null ? null : (float) $max;

        if ($boundMax !== null && $low !== null && $low > $boundMax) {
            return false;
        }

        return ! ($boundMin !== null && $high !== null && $high < $boundMin);
    }
}
