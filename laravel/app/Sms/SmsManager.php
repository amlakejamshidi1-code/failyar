<?php

namespace App\Sms;

use App\Support\PhoneNumber;
use InvalidArgumentException;

/**
 * ساخت درایور پیامک از کانفیگ.
 *
 * قاعدهٔ سخت: درایور `log` در تولید مجاز نیست. بدون این گارد، یک
 * `SMS_DRIVER=log` جامانده در `.env` کد ورود همهٔ کاربران را در فایل لاگ
 * می‌نویسد و هر کسی با دسترسی به لاگ می‌تواند وارد حساب شود.
 */
final class SmsManager
{
    public function __construct(private readonly FakeSender $fake) {}

    /**
     * @throws SmsException
     */
    public function driver(): SmsSender
    {
        $name = strtolower(trim((string) config('sms.driver', 'log')));

        return match ($name) {
            'log' => $this->logDriver(),
            'smsir' => $this->smsIrDriver(),
            'fake' => $this->fake,
            default => throw SmsException::unknownDriver($name),
        };
    }

    /**
     * ساخت درایور بر اساس نام صریح، برای `sms:test --driver=...`.
     *
     * @throws SmsException
     */
    public function driverNamed(string $name): SmsSender
    {
        $current = config('sms.driver');

        config(['sms.driver' => $name]);

        try {
            return $this->driver();
        } finally {
            config(['sms.driver' => $current]);
        }
    }

    /**
     * @throws SmsException
     */
    private function logDriver(): SmsSender
    {
        if (app()->environment('production')) {
            throw SmsException::driverNotAllowed('log', 'production');
        }

        return new LogSender;
    }

    /**
     * @throws SmsException
     */
    private function smsIrDriver(): SmsSender
    {
        $key = (string) config('sms.smsir.api_key', '');

        if ($key === '') {
            throw SmsException::notConfigured('SMSIR_API_KEY تنظیم نشده است.');
        }

        return new SmsIrSender(
            apiKey: $key,
            baseUrl: (string) config('sms.smsir.base_url', 'https://api.sms.ir'),
            templateId: (int) config('sms.smsir.template_id', 123456),
            codeParameter: (string) config('sms.smsir.parameters.code', 'Code'),
            timeout: (int) config('sms.smsir.timeout', 10),
        );
    }

    /**
     * نرمال‌سازی و اعتبارسنجی شماره در یک جا، تا هر مسیری که پیامک
     * می‌فرستد قاعدهٔ یکسان داشته باشد.
     *
     * @throws InvalidArgumentException
     */
    public static function normalizeMobile(string $mobile): string
    {
        $normalized = PhoneNumber::normalize($mobile);

        if ($normalized === null || ! PhoneNumber::isValid($normalized)) {
            throw new InvalidArgumentException('شمارهٔ موبایل معتبر نیست.');
        }

        return $normalized;
    }
}
