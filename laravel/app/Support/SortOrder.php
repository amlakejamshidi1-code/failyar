<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * بازنویسی ترتیب ردیف‌های تنظیمات (ستون sort_order).
 *
 * دو مسیر به این کلاس می‌رسند: دکمه‌های بالا/پایین (بدون جاوااسکریپت) و
 * کشیدن ردیف در فهرست. هر دو فقط جابه‌جایی می‌کنند و مالکیت داده را
 * کنترلر با Policy و scope آژانس تعیین می‌کند.
 */
final class SortOrder
{
    /**
     * آیا مجموعهٔ شناسه‌های درخواست دقیقاً همان مجموعهٔ مجاز است؟
     *
     * @param  list<int>  $requested
     * @param  list<int>  $allowed
     */
    public static function matchesSet(array $requested, array $allowed): bool
    {
        if (count($requested) !== count($allowed)) {
            return false;
        }

        $requested = array_values(array_unique($requested));
        $allowed = array_values(array_unique($allowed));

        sort($requested);
        sort($allowed);

        return $requested === $allowed;
    }

    /**
     * نوشتن sort_order از صفر بر اساس ترتیب دریافتی، در یک تراکنش.
     *
     * @param  class-string<Model>  $modelClass
     * @param  list<int>  $ids
     */
    public static function persist(string $modelClass, array $ids): void
    {
        DB::transaction(function () use ($modelClass, $ids): void {
            foreach ($ids as $position => $id) {
                $modelClass::query()->whereKey($id)->update(['sort_order' => $position]);
            }
        });
    }
}
