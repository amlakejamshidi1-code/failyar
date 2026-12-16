<?php

namespace App\Sms;

use Illuminate\Support\Facades\Log;

/**
 * درایور توسعه: کد فقط در لاگ نوشته می‌شود.
 *
 * چرا لازم است: سندباکس sms.ir پیامک واقعی نمی‌فرستد، پس بدون این درایور
 * جریان کامل ورود با کد را روی گوشی نمی‌شود دید. در تولید این درایور
 * ممنوع است، وگرنه کد ورود در فایل لاگ می‌ماند و هر کسی با دسترسی به
 * لاگ می‌تواند وارد حساب شود.
 */
final class LogSender implements SmsSender
{
    public function sendVerificationCode(string $mobile, string $code): void
    {
        // شماره کامل نوشته نمی‌شود: لاگ ممکن است دست کسی بیفتد که نباید
        // فهرست شماره‌های کاربران را ببیند.
        Log::info('پیامک (درایور log): کد تأیید ساخته شد.', [
            'mobile' => self::mask($mobile),
            'code' => $code,
        ]);
    }

    public function name(): string
    {
        return 'log';
    }

    /** 09121234567 → 0912***4567 */
    public static function mask(string $mobile): string
    {
        if (strlen($mobile) < 8) {
            return '***';
        }

        return substr($mobile, 0, 4).'***'.substr($mobile, -4);
    }
}
