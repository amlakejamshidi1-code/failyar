<?php

namespace App\Support;

use App\Models\FollowUp;

/**
 * برچسب‌ها و نگاشت نمایشی انواع پیگیری.
 */
final class FollowUpOptions
{
    /**
     * @var array<string, string>
     */
    public const TYPES = [
        FollowUp::TYPE_CALL => 'تماس',
        FollowUp::TYPE_MESSAGE => 'پیام',
        FollowUp::TYPE_MEETING => 'جلسه',
        FollowUp::TYPE_NOTE => 'یادداشت',
    ];

    /**
     * @var array<string, string>
     */
    private const TYPE_ICONS = [
        FollowUp::TYPE_CALL => 'phone',
        FollowUp::TYPE_MESSAGE => 'inbox',
        FollowUp::TYPE_MEETING => 'calendar',
        FollowUp::TYPE_NOTE => 'pencil',
    ];

    /**
     * @return array<string, string>
     */
    public static function types(): array
    {
        return self::TYPES;
    }

    /**
     * @return list<string>
     */
    public static function typeKeys(): array
    {
        return array_keys(self::TYPES);
    }

    public static function typeLabel(?string $type): string
    {
        return self::TYPES[$type ?? ''] ?? '—';
    }

    public static function typeIcon(?string $type): string
    {
        return self::TYPE_ICONS[$type ?? ''] ?? 'info';
    }

    public static function statusLabel(?string $type): string
    {
        return self::typeLabel($type);
    }
}
