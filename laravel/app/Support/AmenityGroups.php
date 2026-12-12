<?php

namespace App\Support;

/**
 * گروه‌های ثابت امکانات و برچسب‌های نمایشی.
 */
final class AmenityGroups
{
    /**
     * @var array<string, string>
     */
    public const GROUPS = [
        'general' => 'عمومی',
        'security' => 'امنیت و ایمنی',
        'comfort' => 'راحتی و رفاه',
        'utility' => 'سرویس و زیرساخت',
        'other' => 'سایر',
    ];

    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        return self::GROUPS;
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::GROUPS);
    }

    public static function label(?string $key): string
    {
        return $key === null ? '—' : (self::GROUPS[$key] ?? $key);
    }
}
