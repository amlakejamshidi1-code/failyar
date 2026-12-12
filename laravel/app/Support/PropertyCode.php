<?php

namespace App\Support;

use App\Models\Agency;
use Illuminate\Support\Facades\DB;

/**
 * تولید کد فایل یکتا در آژانس.
 *
 * شمارنده در همان تراکنش ثبت ملک قفل و افزایش می‌یابد تا در درخواست‌های هم‌زمان
 * کد تکراری ساخته نشود و کد آرشیوشده دوباره استفاده نشود.
 */
final class PropertyCode
{
    public static function next(Agency $agency): string
    {
        return DB::transaction(function () use ($agency): string {
            $locked = Agency::query()
                ->whereKey($agency->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $locked->property_code_seq = (int) $locked->property_code_seq + 1;
            $locked->save();

            return 'P-'.$locked->property_code_seq;
        });
    }
}
