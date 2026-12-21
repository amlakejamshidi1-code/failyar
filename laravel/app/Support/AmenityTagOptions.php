<?php

namespace App\Support;

use App\Models\Amenity;
use App\Models\Tag;
use Illuminate\Support\Collection;

/**
 * گزینه‌های مشترک امکانات و برچسب‌های آژانس برای فرم‌ها و فیلترها.
 *
 * هر سه ماژول (ملک، مشتری، تقاضا) از همین یک منبع تغذیه می‌شوند تا فهرست
 * گزینه‌ها و ترتیبشان در کل برنامه یکسان بماند.
 */
final class AmenityTagOptions
{
    /**
     * امکانات فعال، گروه‌بندی‌شده به ترتیب ثابت گروه‌ها.
     *
     * @return Collection<string, Collection<int, Amenity>>
     */
    public static function amenityGroups(): Collection
    {
        $grouped = Amenity::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->groupBy('group');

        $ordered = new Collection;

        foreach (AmenityGroups::keys() as $groupKey) {
            if ($grouped->has($groupKey)) {
                $ordered->put($groupKey, $grouped->get($groupKey));
            }
        }

        return $ordered;
    }

    /**
     * @return Collection<int, Tag>
     */
    public static function activeTags(): Collection
    {
        return Tag::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }
}
