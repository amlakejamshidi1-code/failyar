<?php

namespace App\Support;

/**
 * نگه‌داشتن چند نسخهٔ آخر پشتیبان.
 *
 * چرا جدا: منطق «کدام فایل‌ها حذف شوند» بدون تماس با فایل‌سیستم قابل
 * آزمون است. اگر داخل خود دستور بود، آزمودنش یعنی ساختن فایل واقعی.
 */
final class BackupRetention
{
    /**
     * از میان فایل‌ها، آن‌هایی را برمی‌گرداند که باید حذف شوند.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    public static function toDelete(array $paths, int $keep): array
    {
        $keep = max(1, $keep);

        if (count($paths) <= $keep) {
            return [];
        }

        // تازه‌ترین‌ها می‌مانند؛ قدیمی‌ترها می‌روند.
        $sorted = $paths;

        usort($sorted, static function (string $a, string $b): int {
            $timeA = @filemtime($a) ?: 0;
            $timeB = @filemtime($b) ?: 0;

            return $timeB <=> $timeA ?: strcmp($b, $a);
        });

        return array_values(array_slice($sorted, $keep));
    }
}
