<?php

namespace App\Console\Commands;

use App\Sms\FakeSender;
use App\Sms\SmsException;
use App\Sms\SmsManager;
use App\Support\PhoneNumber;
use Illuminate\Console\Command;
use Throwable;

/**
 * فرستادن یک پیامک آزمایشی به شمارهٔ دلخواه.
 *
 * چرا لازم است: تنها راه اثبات اینکه کلید و قالب sms.ir درست کار می‌کنند،
 * بدون عبور از کل جریان ورود با کد. اگر این دستور روی سرور موفق شود،
 * زیرساخت پیامک سالم است و هر شکست بعدی از منطق ورود می‌آید نه از پیامک.
 */
class SmsTest extends Command
{
    protected $signature = 'sms:test
        {mobile? : شمارهٔ گیرنده به شکل 09xxxxxxxxx}
        {--driver= : درایور دلخواه؛ پیش‌فرض همان SMS_DRIVER}
        {--code= : کد دلخواه؛ پیش‌فرض یک کد تصادفی شش‌رقمی}';

    protected $description = 'فرستادن یک پیامک آزمایشی برای بررسی درست‌بودن کلید و قالب';

    public function handle(SmsManager $manager): int
    {
        $rawMobile = (string) $this->argument('mobile');

        if (trim($rawMobile) === '') {
            $this->error('شمارهٔ گیرنده را بدهید: php artisan sms:test 09120000000');

            return self::FAILURE;
        }

        $mobile = PhoneNumber::normalize($rawMobile);

        if ($mobile === null || ! PhoneNumber::isValid($mobile)) {
            $this->error('شمارهٔ موبایل معتبر نیست؛ باید با ۰۹ شروع شود و ۱۱ رقم باشد.');

            return self::FAILURE;
        }

        $driverName = (string) ($this->option('driver') ?: config('sms.driver', 'log'));

        $code = (string) ($this->option('code') ?: self::randomCode());

        try {
            $sender = $manager->driverNamed($driverName);
        } catch (SmsException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->line('درایور: '.$sender->name());
        $this->line('گیرنده: '.PhoneNumber::normalize($mobile));

        try {
            $sender->sendVerificationCode($mobile, $code);
        } catch (Throwable $exception) {
            // متن خطای ارائه‌دهنده به کاربر نشان داده می‌شود؛ کلید هرگز
            // بخشی از پیام خطا نیست.
            $this->error('ارسال نشد: '.$exception->getMessage());

            return self::FAILURE;
        }

        if ($sender instanceof FakeSender) {
            $this->info('درایور fake: کد در حافظه ثبت شد و پیامکی ارسال نشد.');
        } elseif ($sender->name() === 'log') {
            $this->info('درایور log: کد در storage/logs نوشته شد، بدون درخواست شبکه.');
        } else {
            $this->info('پیامک به '.$sender->name().' تحویل داده شد.');
        }

        if ($sender->name() !== 'smsir') {
            $this->comment('کد آزمایشی: '.$code);
        }

        return self::SUCCESS;
    }

    private static function randomCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}
