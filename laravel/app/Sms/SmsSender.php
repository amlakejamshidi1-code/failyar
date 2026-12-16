<?php

namespace App\Sms;

/**
 * یک راه فرستادن پیامک.
 *
 * سه پیاده‌سازی داریم (log، smsir، fake) و بقیهٔ کد فقط این اینترفیس را
 * می‌شناسد. دلیل: جریان ورود با کد باید بدون شبکه هم آزمون شود، و
 * عوض‌کردن ارائه‌دهنده نباید به کنترلرها و سرویس‌ها دست بزند.
 */
interface SmsSender
{
    /**
     * کد یکبارمصرف را به شماره می‌فرستد.
     *
     * @param  string  $mobile  شمارهٔ نرمال‌شده به شکل 09xxxxxxxxx
     * @param  string  $code  کد خام؛ فقط پیامک و درایور log آن را می‌بینند
     *
     * @throws SmsException وقتی ارسال شکست بخورد
     */
    public function sendVerificationCode(string $mobile, string $code): void;

    /** نام درایور برای گزارش و آزمون. */
    public function name(): string;
}
