<?php

namespace App\Console\Commands;

use App\Support\BackupRetention;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

/**
 * پشتیبان روزانهٔ پایگاه داده و تصاویر ملک.
 *
 * چرا روی دیسک و نه در public_html: پشتیبان پایگاه داده تمام داده‌های
 * آژانس‌ها را دارد. اگر زیر ریشهٔ وب بنشیند، یک اشتباه در .htaccess یا
 * یک آدرس حدسی کافی است تا کل داده عمومی شود. مسیر پیش‌فرض بیرون ریشهٔ
 * وب و با دسترسی ۶۰۰ ساخته می‌شود.
 *
 * چرا mysqldump و نه کپی فایل: پایگاه داده MySQL است و کپی خام فایل‌های
 * InnoDB پشتیبان سازگار نمی‌دهد.
 */
class BackupRun extends Command
{
    protected $signature = 'backup:run
        {--keep=7 : تعداد نسخه‌های نگه‌داشته‌شده}
        {--dir= : پوشهٔ پشتیبان؛ پیش‌فرض storage/backups}';

    protected $description = 'پشتیبان پایگاه داده و تصاویر ملک با نگه‌داری چند نسخهٔ آخر';

    public function handle(): int
    {
        $dir = $this->option('dir') ?: storage_path('backups');
        $keep = max(1, (int) $this->option('keep'));
        $stamp = now()->format('Ymd-His');

        if (! is_dir($dir) && ! @mkdir($dir, 0700, true) && ! is_dir($dir)) {
            $this->error("پوشهٔ پشتیبان ساخته نشد: {$dir}");

            return self::FAILURE;
        }

        @chmod($dir, 0700);

        $database = $this->backupDatabase($dir, $stamp);
        $images = $this->backupImages($dir, $stamp);

        if ($database === null) {
            $this->error('پشتیبان پایگاه داده گرفته نشد.');

            return self::FAILURE;
        }

        $this->info("پایگاه داده: {$database}");

        if ($images !== null) {
            $this->info("تصاویر: {$images}");
        }

        $this->prune($dir, $keep);

        $this->info("نسخه‌های نگه‌داشته‌شده: {$keep}");

        return self::SUCCESS;
    }

    private function backupDatabase(string $dir, string $stamp): ?string
    {
        $config = config('database.connections.mysql');
        $target = "{$dir}/db-{$stamp}.sql.gz";

        $command = [
            self::binary('mysqldump'),
            '--single-transaction',
            '--quick',
            '--skip-lock-tables',
            '--default-character-set=utf8mb4',
            '--no-tablespaces',
            '-h', (string) ($config['host'] ?? '127.0.0.1'),
            '-P', (string) ($config['port'] ?? '3306'),
            '-u', (string) ($config['username'] ?? ''),
            (string) ($config['database'] ?? ''),
        ];

        $process = new Process($command);
        $process->setTimeout(600);

        // رمز از متغیر محیطی می‌آید تا در فهرست پردازه‌ها دیده نشود.
        // PATH هم صریح داده می‌شود: setEnv کل محیط را جایگزین می‌کند و
        // بدون PATH، اجرای هر فرمانی (حتی با مسیر مطلق نمادین) شکست می‌خورد.
        $process->setEnv([
            'MYSQL_PWD' => (string) ($config['password'] ?? ''),
            'PATH' => '/usr/local/bin:/usr/bin:/bin:/usr/sbin:/sbin',
        ]);

        $handle = @fopen('compress.zlib://'.$target, 'wb');

        if ($handle === false) {
            return null;
        }

        $stderr = '';

        $process->run(function (string $type, string $buffer) use ($handle, &$stderr): void {
            if ($type === Process::OUT) {
                fwrite($handle, $buffer);
            } elseif ($type === Process::ERR) {
                // بدون نگه‌داشتن خطا، شکست بی‌صدا می‌شود و رفعش ناممکن.
                $stderr .= $buffer;
            }
        });

        fclose($handle);

        // run() کد خروج را برمی‌گرداند نه بولین؛ ۰ یعنی موفق.
        if ($process->getExitCode() !== 0) {
            @unlink($target);
            $this->error('mysqldump شکست خورد: '.(trim($stderr) ?: 'بدون پیام خطا'));

            return null;
        }

        @chmod($target, 0600);

        return $target;
    }

    private function backupImages(string $dir, string $stamp): ?string
    {
        $source = storage_path('app/private/properties');

        if (! is_dir($source)) {
            return null;
        }

        $target = "{$dir}/images-{$stamp}.tar.gz";

        $process = new Process([self::binary('tar'), '-czf', $target, '-C', dirname($source), basename($source)]);
        $process->setTimeout(600);
        $process->setEnv(['PATH' => '/usr/local/bin:/usr/bin:/bin:/usr/sbin:/sbin']);

        // بدون run()، خواندن کد خروج یا خطا استثنا می‌دهد
        // (Process must be started before calling getErrorOutput).
        $stderr = '';

        $process->run(function (string $type, string $buffer) use (&$stderr): void {
            if ($type === Process::ERR) {
                $stderr .= $buffer;
            }
        });

        if ($process->getExitCode() !== 0) {
            @unlink($target);
            $this->error(trim($stderr) ?: 'پشتیبان تصاویر شکست خورد.');

            return null;
        }

        @chmod($target, 0600);

        return $target;
    }

    /**
     * مسیر کامل یک فرمان سیستمی.
     *
     * چرا: cron با PATH محدود اجرا می‌شود و symlinkها هم گاهی مسیر
     * غیرمنتظره دارند. اگر فرمان پیدا نشود، شکست بی‌صدا می‌شود.
     */
    private static function binary(string $name): string
    {
        foreach (['/usr/bin/', '/usr/local/bin/', '/bin/'] as $prefix) {
            if (is_file($prefix.$name) || is_link($prefix.$name)) {
                return $prefix.$name;
            }
        }

        return $name;
    }

    private function prune(string $dir, int $keep): void
    {
        foreach (['db-', 'images-'] as $prefix) {
            $files = array_values(array_filter(
                glob("{$dir}/{$prefix}*.gz") ?: [],
                'is_file'
            ));

            foreach (BackupRetention::toDelete($files, $keep) as $old) {
                @unlink($old);
            }
        }
    }
}
