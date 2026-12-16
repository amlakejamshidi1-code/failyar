<?php

namespace App\Sms;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * درایور sms.ir روی endpoint تأیید (`/v1/send/verify`).
 *
 * چرا این endpoint: کد یکبارمصرف، همان قالبی است که sms.ir برای این کار
 * ساخته و پارامترش `Code` است. پیامک متنی آزاد نیازمند خط اختصاصی و
 * تعرفهٔ جداگانه است.
 *
 * قاعدهٔ امنیتی این کلاس: کلید API فقط در هدر می‌رود و هرگز در پیام خطا،
 * لاگ یا استثنا نوشته نمی‌شود. پیام خطای ارائه‌دهنده به‌اندازهٔ کافی گویا
 * هست و متن آن هم از سمت ما نیست.
 */
final class SmsIrSender implements SmsSender
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly int $templateId,
        private readonly string $codeParameter,
        private readonly int $timeout,
    ) {}

    public function sendVerificationCode(string $mobile, string $code): void
    {
        if ($this->apiKey === '') {
            throw SmsException::notConfigured('SMSIR_API_KEY خالی است.');
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'Accept' => 'application/json',
            ])
                ->timeout($this->timeout)
                ->asJson()
                ->post(rtrim($this->baseUrl, '/').'/v1/send/verify', [
                    'mobile' => $mobile,
                    'templateId' => $this->templateId,
                    'parameters' => [
                        ['name' => $this->codeParameter, 'value' => $code],
                    ],
                ]);
        } catch (ConnectionException $exception) {
            // پیام اتصال می‌تواند آدرس میزبان داشته باشد، ولی کلید ندارد.
            throw SmsException::transport('sms.ir', $exception->getMessage());
        }

        $this->assertAccepted($response);
    }

    public function name(): string
    {
        return 'smsir';
    }

    /**
     * sms.ir خطا را با کد HTTP 4xx و `status` عددی برمی‌گرداند، پس
     * `successful()` کافی نیست و باید بدنه هم خوانده شود.
     */
    private function assertAccepted(Response $response): void
    {
        $body = $response->json();

        $status = is_array($body) && isset($body['status']) ? (int) $body['status'] : null;
        $message = is_array($body) && isset($body['message']) ? (string) $body['message'] : '';

        if ($response->successful() && $status === 1) {
            return;
        }

        throw SmsException::rejected(
            'sms.ir',
            $status ?? $response->status(),
            $message !== '' ? $message : 'بدون پیام خطا',
        );
    }
}
