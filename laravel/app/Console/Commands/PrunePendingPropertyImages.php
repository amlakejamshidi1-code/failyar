<?php

namespace App\Console\Commands;

use App\Support\PropertyImagePaths;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PrunePendingPropertyImages extends Command
{
    protected $signature = 'property-images:prune-pending {--hours=24 : عمر مجاز فایل‌های موقت}';

    protected $description = 'حذف تصاویر موقت بارگذاری‌شده که ذخیره نشده‌اند';

    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $cutoff = now()->subHours($hours)->getTimestamp();
        $disk = Storage::disk(PropertyImagePaths::DISK);
        $removed = 0;

        foreach ($disk->directories('properties/pending') as $userDirectory) {
            foreach ($disk->directories($userDirectory) as $tokenDirectory) {
                if ($disk->lastModified($tokenDirectory) < $cutoff) {
                    $disk->deleteDirectory($tokenDirectory);
                    $removed++;
                }
            }
        }

        $this->info("تصاویر موقت حذف‌شده: {$removed}");

        return self::SUCCESS;
    }
}
