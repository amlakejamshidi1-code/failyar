<?php

namespace Tests\Unit;

use App\Support\BackupRetention;
use Tests\TestCase;

/**
 * «هفت نسخهٔ آخر» یک قاعده است، نه یک حدس. این تست‌ها قفل می‌کنند که
 * پشتیبان‌گیری هیچ‌وقت نسخهٔ تازه را حذف نکند و تعداد نگه‌داشته‌شده
 * از حد تعیین‌شده بیشتر نشود.
 */
class BackupRetentionTest extends TestCase
{
    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    /** فایلی با زمان تغییر مشخص می‌سازد. */
    private function makeFile(string $name, int $mtime): string
    {
        $path = sys_get_temp_dir().'/backup-retention-'.uniqid('', true).'-'.$name;

        file_put_contents($path, 'x');
        touch($path, $mtime);

        $this->files[] = $path;

        return $path;
    }

    public function test_nothing_is_deleted_when_under_the_limit(): void
    {
        $paths = [
            $this->makeFile('a', 1000),
            $this->makeFile('b', 2000),
        ];

        $this->assertSame([], BackupRetention::toDelete($paths, 7));
    }

    public function test_oldest_files_are_deleted_first(): void
    {
        $old = $this->makeFile('old', 1000);
        $mid = $this->makeFile('mid', 2000);
        $new = $this->makeFile('new', 3000);

        $deleted = BackupRetention::toDelete([$old, $mid, $new], 2);

        $this->assertSame([$old], $deleted);
    }

    public function test_it_keeps_exactly_the_requested_count(): void
    {
        $paths = [];

        for ($i = 1; $i <= 10; $i++) {
            $paths[] = $this->makeFile("f{$i}", 1000 * $i);
        }

        $deleted = BackupRetention::toDelete($paths, 7);

        $this->assertCount(3, $deleted);
        $this->assertCount(7, array_diff($paths, $deleted));
    }

    public function test_the_newest_file_is_never_deleted(): void
    {
        $newest = $this->makeFile('newest', 9999);

        $paths = [$newest];

        for ($i = 1; $i <= 5; $i++) {
            $paths[] = $this->makeFile("o{$i}", 1000 * $i);
        }

        $deleted = BackupRetention::toDelete($paths, 1);

        $this->assertNotContains($newest, $deleted);
        $this->assertNotSame([], $deleted);
    }

    public function test_keep_below_one_is_treated_as_one(): void
    {
        $old = $this->makeFile('old', 1000);
        $new = $this->makeFile('new', 2000);

        $deleted = BackupRetention::toDelete([$old, $new], 0);

        $this->assertSame([$old], $deleted);
    }

    public function test_duplicate_paths_do_not_confuse_the_kept_count(): void
    {
        $a = $this->makeFile('a', 1000);
        $b = $this->makeFile('b', 2000);

        // همان مسیر دوبار آمده — نباید باعث شود فایل زنده حذف شود.
        $deleted = BackupRetention::toDelete([$a, $a, $b], 1);

        $this->assertContains($a, $deleted);
        $this->assertNotContains($b, $deleted);
    }
}
