<?php

namespace App\Support;

/**
 * مقادیر ثابت و برچسب‌های فارسی ماژول فایل‌ها.
 */
final class PropertyOptions
{
    /**
     * @var array<string, string>
     */
    public const LISTING_SECTIONS = [
        'residential' => 'مسکونی',
        'commercial' => 'تجاری',
        'office' => 'اداری',
        'land' => 'زمین',
    ];

    /**
     * @var array<string, string>
     */
    public const PROPERTY_TYPES = [
        'apartment' => 'آپارتمان',
        'villa' => 'ویلا',
        'land' => 'زمین',
        'shop' => 'مغازه',
        'office' => 'دفتر',
        'warehouse' => 'انبار',
    ];

    /**
     * @var array<string, string>
     */
    public const DEAL_TYPES = [
        'sale' => 'فروش',
        'rent' => 'رهن و اجاره',
    ];

    /**
     * @return array<string, string>
     */
    public static function listingSections(): array
    {
        return self::LISTING_SECTIONS;
    }

    /**
     * @return array<string, string>
     */
    public static function propertyTypes(): array
    {
        return self::PROPERTY_TYPES;
    }

    /**
     * @return array<string, string>
     */
    public static function dealTypes(): array
    {
        return self::DEAL_TYPES;
    }

    /**
     * @return list<string>
     */
    public static function listingSectionKeys(): array
    {
        return array_keys(self::LISTING_SECTIONS);
    }

    /**
     * @return list<string>
     */
    public static function propertyTypeKeys(): array
    {
        return array_keys(self::PROPERTY_TYPES);
    }

    /**
     * @return list<string>
     */
    public static function dealTypeKeys(): array
    {
        return array_keys(self::DEAL_TYPES);
    }

    public static function listingSectionLabel(?string $key): string
    {
        return $key === null ? '—' : (self::LISTING_SECTIONS[$key] ?? $key);
    }

    public static function propertyTypeLabel(?string $key): string
    {
        return $key === null ? '—' : (self::PROPERTY_TYPES[$key] ?? $key);
    }

    public static function dealTypeLabel(?string $key): string
    {
        return $key === null ? '—' : (self::DEAL_TYPES[$key] ?? $key);
    }

    public static function statusLabel(?string $key): string
    {
        return match ($key) {
            'active' => 'فعال',
            'archived' => 'آرشیو',
            default => '—',
        };
    }
}
