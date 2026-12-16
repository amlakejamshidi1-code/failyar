<?php

namespace App\Support;

/**
 * آدرس فایل‌های استاتیک با شمارهٔ نسخه.
 *
 * چرا: مرورگر فایل‌های css/js را بر اساس Last-Modified حدس می‌زند و مدت‌ها
 * همان نسخهٔ قدیمی را نگه می‌دارد. نتیجه این بود که بعد از هر استقرار،
 * کاربر هنوز CSS قبلی را می‌دید و تغییر تازه به او نمی‌رسید.
 *
 * راه‌حل: شمارهٔ نسخه از زمان تغییر فایل ساخته می‌شود و به آدرس می‌چسبد.
 * تا فایل عوض نشود آدرس ثابت است (کش کار می‌کند) و به‌محض تغییر، آدرس
 * عوض می‌شود (مرورگر نسخهٔ تازه را می‌گیرد).
 */
final class Assets
{
    /** @var array<string, string> */
    private static array $cache = [];

    public static function url(string $path): string
    {
        $path = ltrim($path, '/');

        if (isset(self::$cache[$path])) {
            return self::$cache[$path];
        }

        $file = public_path($path);
        $url = asset($path);

        if (is_file($file)) {
            $url .= '?v='.filemtime($file);
        }

        return self::$cache[$path] = $url;
    }
}
