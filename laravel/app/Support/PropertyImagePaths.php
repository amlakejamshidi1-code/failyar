<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * ساخت مسیرهای ذخیره‌سازی تصاویر ملک.
 *
 * همهٔ فایل‌ها روی دیسک خصوصی و زیر پوشهٔ آژانس ذخیره می‌شوند تا مسیر
 * مستقیم عمومی وجود نداشته باشد.
 */
final class PropertyImagePaths
{
    public const DISK = 'local';

    public static function propertyDirectory(int $agencyId, int $propertyId): string
    {
        return sprintf('properties/%d/%d', $agencyId, $propertyId);
    }

    public static function fileName(): string
    {
        return Str::uuid()->toString().'.webp';
    }

    public static function pendingToken(): string
    {
        return Str::random(40);
    }

    public static function pendingDirectory(int $userId, string $token): string
    {
        return sprintf('properties/pending/%d/%s', $userId, $token);
    }
}
