<?php

namespace App\Sms;

use RuntimeException;

/**
 * شکست ارسال پیامک.
 *
 * جدا از خطای عمومی: لایهٔ بالاتر باید بتواند بین «ارسال نشد» و «کد غلط
 * بود» فرق بگذارد، و پیام این استثنا هرگز نباید کلید API را در خود داشته
 * باشد — پیام‌ها به لاگ و به صفحه می‌روند.
 */
final class SmsException extends RuntimeException
{
    public static function driverNotAllowed(string $driver, string $environment): self
    {
        return new self(
            "درایور پیامک «{$driver}» در محیط «{$environment}» مجاز نیست."
        );
    }

    public static function unknownDriver(string $driver): self
    {
        return new self(
            "درایور پیامک «{$driver}» شناخته نمی‌شود. مقدار مجاز: log، smsir، fake."
        );
    }

    public static function notConfigured(string $reason): self
    {
        return new self("پیامک تنظیم نشده است: {$reason}");
    }

    public static function rejected(string $provider, int $status, string $message): self
    {
        return new self("{$provider} درخواست را رد کرد ({$status}): {$message}");
    }

    public static function transport(string $provider, string $message): self
    {
        return new self("ارتباط با {$provider} برقرار نشد: {$message}");
    }
}
