<?php

namespace App\Sms;

use RuntimeException;

/**
 * شکست منطق کد یکبارمصرف: سقف، کد غلط، کد منقضی.
 *
 * جدا از `SmsException`: آن یعنی «پیامک نرفت»، این یعنی «این درخواست مجاز
 * نیست». کنترلر باید بتواند این دو را جدا نمایش دهد. پیام‌ها فارسی و
 * آمادهٔ نمایش به کاربرند و هیچ دادهٔ حساسی ندارند.
 */
final class OtpException extends RuntimeException
{
    public static function perPhoneLimit(int $minutes): self
    {
        return new self("برای این شماره در {$minutes} دقیقهٔ گذشته کد کافی فرستاده شده است. لطفاً بعداً تلاش کنید.");
    }

    public static function perIpLimit(int $minutes): self
    {
        return new self("تعداد درخواست کد از این دستگاه زیاد بوده است. لطفاً {$minutes} دقیقهٔ دیگر تلاش کنید.");
    }

    public static function dailyLimit(): self
    {
        return new self('سقف ارسال پیامک امروز پر شده است. لطفاً فردا تلاش کنید یا با مدیر آژانس تماس بگیرید.');
    }

    public static function disabled(): self
    {
        return new self('ورود با کد پیامکی فعلاً فعال نیست؛ با رمز عبور وارد شوید.');
    }
}
